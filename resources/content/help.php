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

    // ---------------------------------------------------------------- Marketing Studio
    ['slug' => 'what-is-marketing-studio', 'category' => 'Marketing Studio', 'title' => 'What you can make in Marketing Studio', 'sort_order' => 12, 'body' => <<<'H'
<p>Marketing Studio helps you get customers. Tell the AI what you want in your own words, and it makes it for you. You do not need a website, a product or a picture to start.</p>
<p>You can make:</p>
<ul>
<li><strong>Ads video:</strong> a short advert video, ready to post.</li>
<li><strong>Flyer:</strong> a promo picture in any size.</li>
<li><strong>Ad copy:</strong> three ready-to-post captions.</li>
<li><strong>Remove background:</strong> cut your product out of a photo.</li>
<li><strong>Enhance picture:</strong> make a photo sharper, cleaner and brighter.</li>
</ul>
<p>There is also a <strong>screen demo recorder</strong> for showing people how something works.</p>
<p>To begin, open <strong>Marketing Studio</strong> from your dashboard (press <strong>Make an ad</strong>), pick a tool, type what you want and press send.</p>
H],
    ['slug' => 'make-an-ad-video', 'category' => 'Marketing Studio', 'title' => 'Make an ad video', 'sort_order' => 13, 'body' => <<<'H'
<p>An ads video is a short video that sells one thing. It is good for WhatsApp status, Instagram, TikTok and Facebook.</p>
<ol>
<li>Open <strong>Marketing Studio</strong> and pick <strong>Ads video</strong>.</li>
<li>Describe your ad. For example: <em>A 5 second ad for my handmade soap, bright and friendly, ends with "Order today".</em></li>
<li>Choose the shape: <strong>Wide (16:9)</strong>, <strong>Tall (9:16)</strong>, <strong>Square (1:1)</strong>, or a custom size. Tall suits TikTok and WhatsApp status.</li>
<li>Choose where you will post it, such as Instagram, TikTok, WhatsApp or Facebook.</li>
<li>Add pictures if you want them in the video. You can attach up to 6.</li>
<li>Press send.</li>
</ol>
<p>Videos take longer than flyers. While it works, your video shows <em>Working</em> in <strong>Your creations</strong>. Refresh the page in a few minutes.</p>
<p>Tip: say who it is for, what you sell and what people should do next ("Order today", "Call now").</p>
H],
    ['slug' => 'make-a-flyer', 'category' => 'Marketing Studio', 'title' => 'Make a flyer or promo picture', 'sort_order' => 14, 'body' => <<<'H'
<ol>
<li>Open <strong>Marketing Studio</strong> and pick <strong>Flyer</strong>.</li>
<li>Write what the flyer should say. For example: <em>Weekend sale on handmade soap, 20% off until Sunday.</em></li>
<li>Choose what it is for: a sale or discount, an event, a new product, an opening or launch, an announcement, hiring, or something else.</li>
<li>Choose a size: <strong>Wide</strong>, <strong>Tall</strong>, <strong>Square</strong> or a custom size.</li>
<li>Attach your own pictures if you like. Press send.</li>
</ol>
<p>When it is ready, it appears in <strong>Your creations</strong>. Press <strong>Download</strong> to save it, then share it or print it.</p>
<p>Tip: put the important words in your message exactly as you want them printed, such as the price, the date and your phone number. Check the spelling before you share.</p>
H],
    ['slug' => 'write-ad-copy', 'category' => 'Marketing Studio', 'title' => 'Write captions and ad copy', 'sort_order' => 15, 'body' => <<<'H'
<ol>
<li>Open <strong>Marketing Studio</strong> and pick <strong>Ad copy</strong>.</li>
<li>Say what you are promoting. For example: <em>New batch of shea butter, free delivery in Lagos.</em></li>
<li>Choose where you will post it, such as Instagram, WhatsApp or Facebook.</li>
<li>Press send.</li>
</ol>
<p>You get three captions. Press <strong>Copy</strong> on the one you like, then paste it into your post. Change any word you want before you share it.</p>
H],
    ['slug' => 'remove-background-enhance-pictures', 'category' => 'Marketing Studio', 'title' => 'Remove a background or improve a photo', 'sort_order' => 16, 'body' => <<<'H'
<p><strong>Remove background</strong> cuts your product out of a photo and leaves it on a clear (transparent) background. <strong>Enhance picture</strong> makes a photo sharper, cleaner and better lit.</p>
<ol>
<li>Open <strong>Marketing Studio</strong> and pick <strong>Remove background</strong> or <strong>Enhance picture</strong>.</li>
<li>Attach the pictures. You can attach up to 6 at a time.</li>
<li>Press send.</li>
</ol>
<p>You get one result for each picture you attached. Find them in <strong>Your creations</strong> and press <strong>Download</strong>.</p>
<p>Tip: start with a clear photo taken in good light. Better photos give better results.</p>
H],
    ['slug' => 'studio-use-your-products', 'category' => 'Marketing Studio', 'title' => 'Use your website, product or course in Studio', 'sort_order' => 17, 'body' => <<<'H'
<p>This is optional. If you pick one of your websites, the AI can use its real products and prices, so your ads match what you sell.</p>
<ol>
<li>In Marketing Studio, open the website choice and pick one of your websites.</li>
<li>Pick a <strong>Product</strong> or a <strong>Course</strong> from that website.</li>
<li>Click the product or course pictures you want to use.</li>
<li>Write your message and press send.</li>
</ol>
<p>Prefer not to? Choose <strong>None, just use what I typed</strong>. Studio works without a website.</p>
H],
    ['slug' => 'studio-credits', 'category' => 'Marketing Studio', 'title' => 'AI credits and how many you can make', 'sort_order' => 18, 'body' => <<<'H'
<p>Marketing Studio shows what you have left at the bottom of the box:</p>
<ul>
<li><strong>AI credits left</strong></li>
<li><strong>Videos left</strong></li>
<li><strong>Flyers and picture edits left</strong></li>
</ul>
<p>Each thing you make uses some of these. The amounts depend on your plan and reset every month. Go to <strong>Billing</strong> to see or change your plan.</p>
<p>If a tool looks greyed out, it is not available on your account right now. Contact support and we will help.</p>
H],
    ['slug' => 'studio-screen-recorder', 'category' => 'Marketing Studio', 'title' => 'Record a screen demo', 'sort_order' => 19, 'body' => <<<'H'
<p>Show customers how to do something, such as how to order. You record your screen, and the video gets a clean background and rounded frame.</p>
<ol>
<li>In Marketing Studio, find <strong>Screen demo recorder</strong> and press <strong>Open recorder</strong>.</li>
<li>Choose a <strong>Background</strong> and the <strong>Frame padding</strong>. Turn on <strong>Add my microphone</strong> if you want to talk.</li>
<li>Press <strong>Start recording</strong> and choose your screen, a window or a browser tab to share.</li>
<li>While you record, click on the preview to point the zoom at that spot. Use <strong>Zoom in</strong> and <strong>Zoom out</strong> or the slider to change it.</li>
<li>Press <strong>Stop</strong>. Watch the preview.</li>
<li>Give it a name and press <strong>Save to my studio</strong>, or press <strong>Download</strong> to keep a copy on your device.</li>
</ol>
<p>Use a desktop browser such as Chrome or Edge. If you see a message that file storage is not set up, you can still record and download your video.</p>
H],
    ['slug' => 'studio-find-and-share', 'category' => 'Marketing Studio', 'title' => 'Find, download and share what you made', 'sort_order' => 20, 'body' => <<<'H'
<p>Everything you make is saved under <strong>Your creations</strong> at the bottom of Marketing Studio.</p>
<ul>
<li><strong>Download:</strong> saves your video or picture to your device.</li>
<li><strong>Copy:</strong> copies your captions so you can paste them into a post.</li>
<li><strong>Delete:</strong> removes it from your list.</li>
</ul>
<p>If an item says <em>Working</em>, it is still being made. Refresh in a few minutes. If it shows an error, try again with a simpler description. If it keeps happening, contact support and tell us which tool you used.</p>
<p>Always read your ad before you share it, especially prices, dates and phone numbers.</p>
H],
];