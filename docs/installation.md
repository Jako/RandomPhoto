## Manual installation

* Upload the transport package to your MODX installation's `core/packages`
  folder or upload it in the MODX Package Manager.
* In the MODX Manager, navigate to the Package Manager page, and select 'Search
  locally for packages' from the dropdown button.
* Click the 'Install' button of RandomPhoto.

## Build it from source

The package is built with [Git Package
Management](https://github.com/theboxer/Git-Package-Management/tree/3.x) 3,
the configuration is in `_build/gpm.yaml`.

* Run `composer dump-autoload` in `core/components/randomphoto/`.
* Run `./bin/gpm package:build randomphoto` in the GPM folder.
