=== Smarfle Reviews ===
Contributors: rathly
Tags: google reviews, reviews, testimonials, rating, local business
Requires at least: 6.4
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Your Google reviews on your website, matched to each page: service pages lead with reviews of that service. For US home service and local businesses.

== Description ==

Smarfle Reviews shows your Google reviews on your WordPress site, straight from your Smarfle account, and picks the right ones for each page. New reviews come from [Smarfle review requests](https://www.smarfle.com/features/review-requests), which can go out after each finished job once you turn them on.

For US home service and local businesses with a Smarfle account (14-day free trial, plans from $19 a month) whose Google Business Profile is connected in Smarfle.

= Reviews that fit the page =

* **By the job:** when you ask a customer for a review in Smarfle and they write one on Google, Smarfle matches the review to that job and its service. Your "Termite treatment" page then leads with reviews from termite jobs.
* **By the page:** reviews that mention what the page is about ("termites" on the termite page) come next.
* **By location:** pick an office to show only its reviews and rating.
* Nothing fits? Your latest 5-star reviews. Different pages lead with different reviews, so your site never repeats the same three.

= Two blocks =

* **Smarfle reviews**: grid, carousel or list; 1 to 12 reviews; 4 and 5 stars or 5 stars only; reviewer photos, your replies and a "Write a review" button, each on or off.
* **Smarfle review badge**: your Google rating and number of reviews, linking to your Google listing.

Both are also Elementor widgets and shortcodes: `[smarfle_reviews layout="carousel" count="6"]` and `[smarfle_review_badge]`.

= Honest =

* Your own Google reviews only, with the reviewer's name and photo as Google shows them, and a link to your listing.
* The rating and count are Google's own numbers, not an average of a few reviews.
* No review star markup: Google does not show stars for reviews a business shows about itself on its own site and treats that markup as spam, so this plugin adds none.

= Light on your site =

Reviews refresh once a week and are saved on your site; pages never wait for Smarfle. No jQuery and no cookies, and nothing about your visitors is sent to Smarfle; about 3 KB of styles, and a 1 KB script only for the carousel. Saved reviews are hidden if Smarfle has not answered for 30 days.

== External services ==

This plugin connects your website to **Smarfle** (https://www.smarfle.com), the service business software that holds your Google reviews (from your Google Business Profile, connected in Smarfle). It is needed to show your reviews.

What is sent, and when:

* **When you press Connect to Smarfle** (shared by all Smarfle plugins): you are sent to smarfle.com to sign in and approve the website. Smarfle receives your site's address and name, and gives the website a key (stored in your WordPress database, never shown to visitors). Addresses: https://www.smarfle.com/connect/wordpress and https://www.smarfle.com/api/plugin/v1/connect/token
* **Once a week** (and when you press Refresh reviews, at most once a week): the website asks for your reviews and Google rating. Sent: the key, the WordPress and PHP version and the installed Smarfle plugins. Address: https://www.smarfle.com/api/plugin/v1/reviews
* **Once a week**, shared by all Smarfle plugins: your business info (services, offices). Address: https://www.smarfle.com/api/plugin/v1/site
* **When you press Disconnect or delete the last Smarfle plugin**: Smarfle is told to stop the website's key. Address: https://www.smarfle.com/api/plugin/v1/disconnect

Reviewer photos are shown as Google provides them: a visitor's browser loads each photo from Google's servers (lh3.googleusercontent.com), without sending the page address. Turn photos off in the block to avoid that.

Smarfle Terms of Service: https://www.smarfle.com/terms
Smarfle Privacy Policy: https://www.smarfle.com/privacy
Google Privacy Policy: https://policies.google.com/privacy

== Installation ==

1. Install from Plugins > Add New (search "Smarfle"), or upload the zip.
2. Activate, open the **Smarfle** menu and press **Connect to Smarfle** (skip this if another Smarfle plugin already connected the site).
3. Add the **Smarfle reviews** block to any page.

== Frequently Asked Questions ==

= Do I need a Smarfle account? =

Yes: the reviews come from your Smarfle account, with your Google Business Profile connected there. The 14-day free trial works fully; plans start at $19 a month. Smarfle is for businesses in the United States. Before connecting, the blocks show sample reviews to you only.

= How does a service page get the right reviews? =

When Smarfle sends a review request after a job and the customer then reviews you on Google, Smarfle saves which job (and service) the review came from. A page about that service leads with those reviews. Pages without a match use the reviews that mention the page's subject, then your latest 5-star reviews. You can also choose the service on each block.

= Why are there no review stars in Google search results? =

Google does not show review stars for reviews a business shows about itself on its own website, and it treats that markup as spam. Your stars belong on your Google listing, where this plugin's "Write a review" button sends happy customers.

= Can I show only some reviews? =

Choose 4 and 5 stars or 5 stars only, a service, and a location. The rating badge always shows Google's real rating and count.

= How often do reviews update? =

Once a week, by themselves. You can press Refresh reviews once a week on the Smarfle page.

== Screenshots ==

1. Reviews in a grid on a service page, led by reviews of that service.
2. The carousel.
3. The Google rating badge.
4. The Smarfle page in WordPress.

== Changelog ==

= 1.0.1 =
* Visitor details saved while Smarfle was briefly unreachable are resent only to the Smarfle connection they were taken for, and are deleted when you disconnect.

= 1.0.0 =
* First release: reviews (grid, carousel, list) matched to each page, rating badge, Elementor widgets and shortcodes.
