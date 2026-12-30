# Gadzhidaudov Doctors Manager

A WordPress plugin for managing doctors and services with native post types, hierarchical taxonomies, and ordered relationships. The active theme renders the catalog. The plugin has no build step or external service dependency.

## Install

Upload the release ZIP under **Plugins → Add Plugin → Upload Plugin**, activate it, and add doctors and services from the WordPress dashboard. Assign doctors from the service editor. See [the plugin readme](readme.txt) for minimum requirements and editor details.

The ZIP contains the source tree for GitHub and WordPress.org. The plugin folder and text domain are `gadzhidaudov-doctors-manager`. If your installation uses that folder, back up the site and upload the new ZIP as a replacement. Existing catalog records, relationships, and links are retained.

## Integrate with a theme

The plugin registers `doctor` and `service` post types and the `doctor_specialty` and `service_category` taxonomies. Theme templates can call `DGDoctors\API::get_doctors_for_service($service_id)` and `DGDoctors\API::get_services_for_doctor($doctor_id)`. REST consumers use the native `/wp-json/wp/v2/doctor` and `/wp-json/wp/v2/service` routes. Catalog records use the standard WordPress editor and post capabilities.

## License

Copyright © DG. Licensed under GPL-2.0-or-later. See [LICENSE](LICENSE), [COPYING](COPYING), and [NOTICE](NOTICE.txt).
