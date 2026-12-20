<?php

return [
    ['slug' => 'create-your-first-website', 'category' => 'Getting started', 'title' => 'Create your first website', 'sort_order' => 1, 'body' => <<<'H'
<p>Pick what you want to do, choose a template, then change it until it looks right.</p>
<ol>
<li>Log in and press <strong>Create website</strong>.</li>
<li>Say what you are building: courses, bookings, a store, or something else. Add your business name, country and contact email.</li>
<li>Choose a template. You can preview each one on desktop and phone.</li>
<li>Edit the text and pictures. Changes save by themselves.</li>
<li>Press <strong>Publish</strong>. Your site goes live on a free address like <code>yourname.pagezo.app</code>.</li>
</ol>
H],
    ['slug' => 'change-your-template', 'category' => 'Getting started', 'title' => 'Change your template', 'sort_order' => 2, 'body' => <<<'H'
<p>You can start again from another template at any time. Your text and pictures stay in your media library.</p>
<ol><li>Open your website and go to <strong>Templates</strong>.</li><li>Pick a new one and choose <strong>Use this template</strong>.</li><li>Copy over any text you want to keep, then publish.</li></ol>
<p>Every change is saved in version history, so you can go back with one click.</p>
H],
    ['slug' => 'upload-your-logo', 'category' => 'Design', 'title' => 'Upload your logo', 'sort_order' => 3, 'body' => <<<'H'
<p>Use a wide logo with a transparent background, 40 to 80 pixels high. PNG, WebP or SVG all work.</p>
<ol><li>Open the editor and select the logo in the header.</li><li>Choose <strong>Replace image</strong> and pick your file from the media library, or upload a new one.</li><li>Add a short description of the logo in the alt text box.</li></ol>
<p>Files go straight to your storage. The limit for one file depends on your plan.</p>
H],
    ['slug' => 'connect-bachs', 'category' => 'Payments', 'title' => 'Connect Bachs to take payments', 'sort_order' => 4, 'body' => <<<'H'
<p>Your customers pay you directly. {{site_name}} never holds your money.</p>
<ol>
<li>Create your own Bachs account.</li>
<li>In Bachs, create an API key and copy it.</li>
<li>In {{site_name}}, open <strong>Payments</strong> in your store, booking or course dashboard and choose Bachs.</li>
<li>Paste the key. Copy the webhook address and secret we show you into Bachs.</li>
<li>Press <strong>Test connection</strong>.</li>
</ol>
<p>Until a payment provider is connected, your pages show a setup reminder and cannot take payments.</p>
H],
    ['slug' => 'add-a-product', 'category' => 'Store', 'title' => 'Add your first product', 'sort_order' => 5, 'body' => <<<'H'
<ol><li>Open your store dashboard and go to <strong>Products</strong>.</li><li>Press <strong>Add product</strong>.</li><li>Add a title, description, pictures and price. Choose physical or digital.</li><li>For sizes or colours, add options. Each one can have its own price and stock.</li><li>Set it to <strong>Active</strong> and save.</li></ol>
<p>The number of products you can add depends on your plan.</p>
H],
    ['slug' => 'add-a-custom-domain', 'category' => 'Domains', 'title' => 'Use your own domain name', 'sort_order' => 6, 'body' => <<<'H'
<p>Custom domains are on paid plans.</p>
<ol>
<li>Open your website, go to <strong>Domains</strong> and type your domain.</li>
<li>We show you the DNS records to add. Copy them into the place where you bought your domain.</li>
<li>Wait. It can take a few minutes or a few hours. The status moves from <em>Pending DNS</em> to <em>Issuing SSL</em> to <em>Active</em>.</li>
</ol>
<p>If it stays on Pending DNS, check the records for typos and that you have no old records for the same name.</p>
H],
    ['slug' => 'publish-your-website', 'category' => 'Getting started', 'title' => 'Publish your website', 'sort_order' => 7, 'body' => <<<'H'
<p>Before you publish we check the basics: site name, description, icon, required legal pages, and that no demo text is left.</p>
<ol><li>Open the editor and press <strong>Publish</strong>.</li><li>Fix anything the checklist points out.</li><li>Press <strong>Publish</strong> again. Your site is live in a few seconds.</li></ol>
<p>If your subscription lapses, your published sites show a neutral "temporarily unavailable" page. Nothing is deleted, and they come back when a payment goes through.</p>
H],
    ['slug' => 'cancel-your-subscription', 'category' => 'Billing', 'title' => 'Cancel your subscription', 'sort_order' => 8, 'body' => <<<'H'
<ol><li>Go to <strong>Billing</strong>.</li><li>Press <strong>Cancel subscription</strong>. You can tell us why, but you do not have to.</li></ol>
<p>You keep your plan until the end of the period you already paid for, then move to the Free plan. Nothing is deleted. You can subscribe again whenever you like.</p>
H],
    ['slug' => 'invoices-and-receipts', 'category' => 'Billing', 'title' => 'Find your invoices and receipts', 'sort_order' => 9, 'body' => <<<'H'
<p>Every payment gets a numbered receipt.</p>
<ol><li>Go to <strong>Billing</strong>.</li><li>Scroll to <strong>Billing history</strong>.</li><li>Press <strong>PDF</strong> next to a payment.</li></ol>
<p>You are charged in US dollars. Prices shown in your own currency are an estimate from a daily exchange rate.</p>
H],
    ['slug' => 'contact-support', 'category' => 'Help', 'title' => 'Contact support', 'sort_order' => 10, 'body' => <<<'H'
<p>If you cannot find the answer here, write to us. Use the <strong>Help</strong> button inside your dashboard, or the contact form on our website.</p>
<p>Tell us what you were trying to do, what happened instead, and which website it was about. A screenshot helps a lot.</p>
H],
    ['slug' => 'update-your-card', 'category' => 'Billing', 'title' => 'Update your card or fix a failed payment', 'sort_order' => 11, 'body' => <<<'H'
<p>If a payment fails, we email you and try again for several days. Your websites stay online while we retry.</p>
<ol><li>Go to <strong>Billing</strong> and press <strong>Update card</strong>.</li><li>Change your card on the secure page that opens.</li></ol>
<p>When a payment goes through, everything goes back to normal.</p>
H],
];
