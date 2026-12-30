=== Gadzhidaudov Doctors Manager ===
Contributors: gadzhidaudov
Tags: doctors, services, medical, directory
Requires at least: 7.1.4
Tested up to: 7.2
Requires PHP: 8.5.4
Stable tag: 0.2.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/old-licenses/gpl-2.0.html

Manage doctors, services, specialties, service categories, and doctor-service relationships in WordPress.

== Description ==

Create doctor profiles and service pages, organise them into specialties and categories, and select related doctors from the service editor. Each relationship is stored on the service. Themes can use the PHP API to find related doctors and services in either direction.

* Manage profiles, services, and relationships using the WordPress editor.
* Group doctors and services with hierarchical taxonomies.
* Use the native WordPress REST API for catalog data. Public catalog responses omit private, unpublished, and password-protected relationship targets.
* Render archives and individual pages with your active theme. ACF is not required.

== Installation ==

1. In WordPress, open Plugins > Add Plugin > Upload Plugin and upload the ZIP. Activate the plugin.
2. Open Doctors or Services in the dashboard. Add a specialty, a category, and your first records.
3. Open a service and select its related doctors in the service editor.

If the plugin is already installed in the `gadzhidaudov-doctors-manager` folder, back up the site, then upload the ZIP and choose to replace the existing installation. The plugin keeps catalog records, taxonomies, and relationships when deactivated or removed.

== Frequently Asked Questions ==

= How do I display the catalog? =

Your active theme renders `/doctors/` and `/services/` when pretty permalinks are enabled. Add those archives to your navigation or customise their templates in your theme.

= Does the plugin provide appointment booking? =

The plugin manages a public directory of doctors and services. Booking, patient records, and payment processing are outside its scope.

= Who can edit the catalog? =

The plugin uses the standard WordPress post capabilities. Administrators and editors can manage the catalog. Authors can edit their own entries. WordPress capabilities also apply to authorised REST writes.

= What happens when I deactivate or remove the plugin? =

WordPress stops showing the catalog routes while the plugin is inactive. The plugin keeps doctors, services, terms, and relationships so you can reactivate it later.

== Changelog ==

= 0.2.1 =
* Prepare the directory package and document in-place updates.
* Check the editor nonce and edit permissions before reading catalog fields.
* Prevent activation while the existing Doctors Manager copy is active.
* Keep the existing public catalog API, content keys, and REST routes.

= 0.2.0 =
* Restrict public field and relationship visibility.
* Validate editor and REST writes and detect content type registration conflicts.

= 0.1.0 =
* Introduce the doctors and services catalog, taxonomies, relationships, and PHP API.
