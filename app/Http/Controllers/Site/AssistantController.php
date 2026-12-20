<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Support\SiteResolver;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

/**
 * The AI storefront assistant: a floating chat on the seller's published site.
 * Answers from the shop's real catalog, booking services and FAQs; counts
 * against the seller's storefront_chat_messages_month limit; falls back to a
 * polite "message us" when the AI is off, out of credits or unsure.
 */
class AssistantController extends Controller
{
    public function chat(Request $request)
    {
        $site = SiteResolver::fromRequest($request);
        abort_unless($site && $site->hasBackend(), 404);

        // The seller can switch the widget off, and the platform feature + credits still gate it.
        abort_unless($site->setting('assistant_enabled') && \App\Support\Feature::enabled('storefront_ai_chat', $site->user), 404);

        $owner = $site->user;
        $state = \App\Services\Ai\CreditLedger::state($owner, 'storefront_chat_messages_month');
        if ($state['remaining'] < 1) {
            return response()->json(['reply' => 'Thanks for your message! The assistant is resting for today, please message us directly on WhatsApp or email.']);
        }

        $data = $request->validate([
            'message' => ['required', 'string', 'max:500'],
            'history' => ['nullable', 'array', 'max:6'],
            'history.*' => ['string', 'max:300'],
        ]);

        ['model' => $model] = \App\Services\Ai\AiManager::resolve('storefront_assistant');
        $usage = \App\Services\Ai\CreditLedger::reserve($owner, 'storefront_assistant', max(1, $model->credit_cost),
            $model->estimateMicroUsd(1500, 200), 'Storefront chat: '.mb_substr($data['message'], 0, 80), $site->id);

        try {
            $r = \App\Services\Ai\AiManager::chat($model, $this->systemPrompt($site), $this->context($site, $data['message'], $data['history'] ?? []));
            \App\Services\Ai\CreditLedger::charge($usage, max(1, $model->credit_cost), $r['tokens_in'], $r['tokens_out'],
                $model->estimateMicroUsd($r['tokens_in'], $r['tokens_out']));

            return response()->json(['reply' => mb_substr(trim($r['text']), 0, 900)]);
        } catch (\Throwable $e) {
            \App\Services\Ai\CreditLedger::refund($usage, $e->getMessage());

            return response()->json(['reply' => 'Sorry, I could not answer just now. Please use the contact details below the chat.']);
        }
    }

    private function systemPrompt($site): string
    {
        return <<<'PROMPT'
You are the sales assistant on a small-business website. Answer buyer questions in 1-3 short sentences.
Rules: be warm and direct; use only the facts in the context below; never invent prices, stock, dates or policies;
if something is not in the context, say what you do know and point the buyer to messaging the shop directly.
No emojis. Plain English.
PROMPT;
    }

    private function context($site, string $message, array $history): string
    {
        $products = $site->storeProducts()->where('active', true)->orderBy('sort_order')->limit(20)->get()
            ->map(fn ($p) => '- '.$p->name.': '.\App\Support\SiteMoney::format((int) $p->price_minor, \App\Support\SiteMoney::siteCurrency($site))
                .($p->isAvailable() ? '' : ' (sold out)'))->implode("\n");

        $services = $site->bookingServices()->where('active', true)->limit(10)->get()
            ->map(fn ($s) => '- '.$s->name.' ('.$s->duration_minutes.' min, '.\App\Support\SiteMoney::format((int) $s->price_minor).')')->implode("\n");

        $contact = 'WhatsApp: '.($site->whatsappNumber() ? '+'.$site->whatsappNumber() : 'not set')
            .' | Email: '.($site->user?->email ?? 'not set');

        $previous = $history !== [] ? "\nEarlier in this chat:\n".implode("\n", $history)."\n" : '';

        return $previous."\nBusiness: ".$site->name."\nProducts:\n".($products ?: '(none)')."\nBookable services:\n".($services ?: '(none)')."\nContact: ".$contact."\n\nBuyer asks: ".$message;
    }
}
