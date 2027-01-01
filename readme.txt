=== SmartFoodAdvisor Pantry ===
Contributors: mystero
Tags: recipes, ingredients, pantry, shopping list
Requires at least: 6.8
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Let readers check what they have and copy missing ingredient quantities right on your WP Recipe Maker cards. No account needed.

== Description ==

Add one “Check my pantry” button below the ingredients in a recipe template you choose. Your readers can work through the ingredients and keep the instructions in view on the same page.

If a recipe calls for 200 g of pasta and a reader enters 170 g, the list shows the remaining 30 g. A reader who has enough can just tick the ingredient. Ranges, amounts in words and ingredients without quantities stay on the list for review until checked.

* Use a separate check for each recipe on the page.
* Enter quantities in the listed unit, including decimals and common fractions such as 1/2 or 1 1/2.
* Copy the remaining ingredients and any items still to check. A selectable text box is available if the browser blocks copying.
* Close the check to return to the recipe. Reopening it on the same page keeps the entries. Reset clears them.
* The interface uses WordPress language packs when available. Ingredient names come from your recipe.

This independent plugin by Rosato Solutions GmbH requires [WP Recipe Maker](https://wordpress.org/plugins/wp-recipe-maker/). It works with the free edition. The publisher chooses where to add the shortcode. Activating the plugin leaves existing posts and templates unchanged.

**Privacy**

The calculation runs in the reader’s browser. The check makes no external service requests, sets no cookies and saves no entries to the database or browser storage. There is no analytics or account connection. The reader can choose to copy the list to the system clipboard. Other plugins and the site’s own scripts have their own privacy practices.

**Optional website link**

The default shortcode shows no public credit or external link. Publishers who specifically want an “About SmartFoodAdvisor” link below the open check can use `[smartfoodadvisor_pantry show_info_link="yes"]` instead. The link opens [SmartFoodAdvisor](https://www.smartfoodadvisor.com/) in a new tab with no referrer, recipe, pantry quantities or tracking parameters. Opening the link contacts the website in the same way as any other visit. Remove the attribute to turn the link off. Both choices offer the same pantry check.

== Installation ==

1. Install and activate WP Recipe Maker and SmartFoodAdvisor Pantry.
2. Open the WP Recipe Maker template editor. Duplicate the recipe template you want to use.
3. Choose Edit HTML and place `[smartfoodadvisor_pantry]` on a line below the ingredient block, outside any other shortcode’s attributes.
4. Save the copy and preview it on a recipe post. Use that template on the recipes where you want the button.
5. Check the original quantities on a published page, including any fractional amounts. Clear any page cache after changing templates.

See the [template editor instructions](https://help.bootstrapped.ventures/wp-recipe-maker/template-editor/features/adding-text-html-or-3rd-party-shortcodes/) or open Settings > SmartFoodAdvisor Pantry for setup help.

== Screenshots ==

1. The Check my pantry button appears below the ingredients in a WP Recipe Maker recipe card.
2. Enter 170 g of pasta for a 200 g recipe and the check shows the 30 g still needed. Tick ingredients you have in full.
3. On a phone, copy the remaining amounts and ingredients that need a manual check.

== Frequently Asked Questions ==

= Can I add this to any post? =

The shortcode needs a WP Recipe Maker recipe template with ingredients and a browser with JavaScript enabled. It does not read arbitrary blog posts, scan other websites or change the site’s recipes. The check supports up to 50 ingredient groups and 200 ingredients per card.

= Does it follow a reader’s changes to servings or units? =

The check uses the original recipe quantities. It does not follow interactive portion changes or convert units. For 1 kg of flour shown as 1000 g, enter 1000 in the gram field. Check the original recipe for ingredient notes and preparation details.

= Can the plugin read my SmartFoodAdvisor household inventory? =

This version works entirely on the recipe page. Readers enter the quantities themselves.

= What happens if I remove the plugin? =

Switch back to the original recipe template or remove the shortcode before deactivating the plugin. Clear page caches if needed. There are no pantry records or plugin settings to remove.

== Changelog ==

= 1.0.1 =
* Use WordPress.org language packs instead of bundled translation files.

= 1.0.0 =
* First release with a per-card pantry check, exact quantity comparisons, manual review of unclear amounts and a copyable list.
