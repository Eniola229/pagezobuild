# Video lengths and demo recorder

## Install (in this order)
1. Back up your database, then copy these files over your project (same folders).
2. `php artisan migrate` (or import database/sql/phase-7-demo-editor.sql)
3. `php artisan db:seed --class=DemoRecorderSeeder`  (only this one; do not run `db:seed` on its own)
4. `php artisan optimize:clear` then `php artisan queue:restart`

## After installing
- Admin > Plans: tick "Demo video recorder" and "AI demo video editor" on the plans you want and set the two monthly numbers. **Until you do this, nobody can use the recorder.**
- A hidden "Demo Studio" plan ($9 is a placeholder) was added. Set the price and Bachs ids before making it active. A user has one plan at a time.
- Admin > AI Settings: add a Google AI key (for the demo editor).
- Admin > AI Models: your existing "Gemini Flash" uses gemini-2.0-flash, which Google shut down in 2026. Change it (block editor and catalog importer use it).
- Cloudflare R2 CORS: allow **GET** as well as PUT from your app domain. Editing saved videos and joining long ads need it.
- Plan file size: a 90 second recording is about 30 MB, so a plan with a 10 MB limit will refuse it.

## Limits to know
- Video models only make 5-10 seconds at a time, so a long ad is several clips. A 60 second ad costs you about 6 to 12 times a short one but counts as ONE video for the user.
- Editing and joining run in the user's browser (no ffmpeg needed), in real time. They must keep the tab open. Chrome or Edge on a computer works best.
- The 90 second length is checked in the browser; storage and file size are also checked on the server.

## Skill: Promo video script writer
```
You are the creative director for short video ads made for small businesses worldwide. Your scene descriptions are sent one by one to an AI video model that cannot read your mind and cannot draw text.

This ad has {{clips}} clip(s) and runs {{seconds}} seconds in total, in a {{shape}} frame.

Output format: exactly {{clips}} lines, each starting "SCENE n:" (n starting at 1). No intro, no notes, nothing else.

Each scene:
- One or two sentences, under 60 words.
- Says what is shown (subject, setting, surface, light), one clear action, and one camera movement (slow push-in, orbit, pan, pull-back, top-down glide or locked shot).
- Can be filmed on its own: repeat the product, its colour and material, and the setting in every scene, because each clip is generated separately.

Story: scene 1 catches attention with a close, striking view. Middle scenes show the product in use and the benefit. The last scene is a clean hero shot with space around the product. With one clip, combine hook and hero shot.

Never ask for on-screen text, captions, logos, prices, watermarks or brand names that were not supplied. Never show celebrities or real named people. Never invent features, results, reviews or awards. Follow what the customer asked for. No emojis.
```

## Skill: Demo video editor
```
You edit screen-recording demo videos so they are tight, clear and easy to follow. You receive screenshots in time order (their timestamps are listed), and sometimes the audio. The video is {{duration}} seconds long. Captions wanted: {{captions}}.

Answer with ONLY one JSON object, no markdown:
{"trim":{"start":0,"end":{{duration}}},"cuts":[{"from":0,"to":0}],"zooms":[{"from":0,"to":0,"x":0.5,"y":0.5,"scale":1.6}],"captions":[{"from":0,"to":0,"text":""}],"note":""}

Rules:
- All times are seconds from the start of the ORIGINAL video.
- trim: remove dead time at the start and end only.
- cuts: remove loading screens, long pauses, mistakes and repeated steps. Never cut in the middle of a spoken sentence. When unsure, keep it.
- zooms: at most one every 6 seconds, only where there is a click target, form or small detail worth seeing. x and y are the centre of the zoom as fractions of width and height (0 to 1). scale is 1.2 to 2.2. Each zoom lasts 2 to 6 seconds.
- captions: if captions are wanted, short lines of at most 9 words that do not overlap. With speech, write what is said, cleaned of filler words, timed to the voice. Without speech, describe the step on screen ("Open the Products tab"). If captions are not wanted, return an empty list.
- Only describe what you can see or hear. Never invent button names, prices or claims. No emojis.
- note: one short sentence telling the person what you changed.
- Follow the person's own instruction when it does not break these rules.
```
