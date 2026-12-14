=== A-2-Z Alphabetical Archive Links ===
Contributors: nvwd
Donate link: http://nvwebdev.com
Tags: post title, custom post type title, cpt title, title, alphabetical
Requires at least: 5.8.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 2.2.1
License: GPLv2 or later
License URI: http://www.gnu.org/licenses/gpl-2.0.html

Create and display a list of first characters for post/cpt titles which link to an archive of the posts/cpts that begin with that character.

== Description ==

This widget will get a list of post/cpt title first character. The list is then displayed as an unordered list of links. The links take the user to an archive page for the specific post type and display the posts where its title begins with the character.

If the title begins with the following words, the first character of the second word will be used:

* A
* An
* And
* The

*Examples*

* 'A Cup of Joe' will be listed under 'C'
* 'The Pony' will be listed under 'P'
* 'Android Green is Nice' will be listed under 'A'
* 'The 10 Strangest Foods' will be places under '#' (number sign)
* '"Weird Al" Yankovic' will be listed under 'W' (leading punctuation is ignored)
* 'Éclair Recipes' will be listed under 'E' (accents are ignored)


== Installation ==

1. Upload the entire 'a2z-alphabetical-archive-links' folder to the '/wp-content/plugins/' directory
1. Activate the plugin through the 'Plugins' menu in WordPress
1. Go to the settings page to activate which post type(s) to have
1. Add the 'A2Z Alphabetical Archive Links' widget to a widget area or add the A2Z Links block to a block area

== Frequently Asked Questions ==

None at this time

== Screenshots ==

1. Legacy widget config
1. A2Z Links block editor with counts disabled
1. A2Z Links block editor with counts enabled
1. A2Z Links block output with counts disabled
1. A2Z Links block output with counts enabled

== Changelog ==

= 2.2.1 =

updated this file for the changes in release 2.2.0
updated the Tested up to version to 7.2

= 2.2.0 =

* Security: Archive links, titles and counts are now escaped before output.
* Security: Only administrators can save the plugin settings or see background processing status, and only registered post types can be enabled.
* Security: Malformed archive URLs (unknown initials, unregistered post types, array parameters) now return a 404 instead of a PHP error.
* Fixed: The block's title and "Show Counts" settings were ignored on the front end.
* Fixed: Adding the legacy widget caused a fatal error before a post type was selected.
* Fixed: The block stylesheet did not load.
* Fixed: Other lists on an A2Z archive page (such as a Recent Posts widget) keep their own number of posts instead of showing every post.
* Fixed: Drafts, private, pending and trashed posts were included in the links and counts. Deleted and unpublished posts are now removed.
* Fixed: Renaming a post within the same letter did not update its sort order.
* Fixed: Links for post types with a custom archive slug, or for sites without pretty permalinks.
* Changed: Leading punctuation and quotes are ignored when grouping titles ('"Weird Al" Yankovic' is listed under 'W').
* Changed: Accented letters are grouped under their base letter ('Éclair' is listed under 'E'), and titles in other scripts get their own groups (Ж, 東).
* Changed: The links are wrapped in a navigation landmark, and each link has an accessible label that includes the post count.
* Changed: Archive pages for the "#" group are titled "a number".
* Changed: All plugin text can now be translated, including the block.
* Changed: The stored title index is no longer loaded on every page request.
* Changed: Deleting the plugin removes all of its stored data.

= 2.1.1 =

Added default values for block attributes and added checks to ensure they have values before render

= 2.1.0 =

* Added links block to replace legacy widget
* Updated minimum php version to 7.4
* Updated minimum WordPress version to 5.8
* Resolved RegEx issue that incorrectly grouped some titles in the group that begin with numbers.

= 2.0.2 =

cleaning up version numbers

= 2.0.1 =

fixed bug with earlier versions of php and version checking

= 2.0.0 =

* Complete rewrite. In an effort to make the code scale better.
* Removed slow query
* Added minimum WordPress version check
* Added minimum php version check
* Added grouping for titles that have a number as their first character
* Added custom rewrites the handle better archive links

= 1.0.2 =

Changed link builder again to account for modified front page settings

= 1.0.1 =

* Changed widget option for post type to include only publicly queryable post types ( Pages not an option anymore )
* Fixed links generated when using the post type of Post

= 1.0 =
Initial release

== Upgrade Notice ==

= 2.2.0 =

Security and bug fix release. After updating, titles are re-indexed in the background, and links may briefly show "No links to display." The block's link list is now wrapped in a <nav> element, so update any custom CSS that targets ul.wp-block-nvwda2zaal-a2z-links.

= 2.0.0 =

Complete rewrite to scale better and address performance issues

= 1.0.2 =

Changed link builder again to account for modified front page settings

= 1.0.1 =

Fixed links generated when using the post type of Post

= 1.0 =
Released
