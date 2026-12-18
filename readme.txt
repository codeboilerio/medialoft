=== Medialoft – Media Library Folders ===
Contributors: codeboiler
Tags: media library, folders, media folders, file manager, organize media
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 0.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Put your media library into folders. Drag and drop files, nest folders, and pick from folders in the block editor's media window.

== Description ==

Medialoft adds a folder tree to the WordPress media library. Make folders, put folders inside folders, and drag files onto them. The same tree shows in the Media Library (grid and list views) and in the media window you open from the block editor, the classic editor and "Set featured image", so you find the right image without scrolling through hundreds of them.

Folders are labels, not directories. **Your files never move on disk and their addresses never change**, so nothing on your site breaks, and you can turn Medialoft off at any time.

**Folders**

* Unlimited folders, nested as deep as you like
* "All files" and "Uncategorised" views, with a file count on every folder
* New folder, rename, move to another folder (drag it) and delete, right in the tree
* Deleting a folder never deletes files: they go to Uncategorised, and subfolders move up one level
* The tree remembers which folders you left open

**Moving files**

* Drag one file, or a whole selection, onto a folder
* Bulk move from the list view's Bulk actions menu ("Move to folder")
* A "Folder" field in every file's details
* Files you upload while a folder is open go straight into it, in the media window and on Media → Add New

**Everywhere you pick media**

* Media Library grid view and list view
* The media window in the block editor, the Site Editor and the classic editor
* Keyboard: arrow keys move through the tree, Enter opens a folder, F2 renames, Delete deletes

**Medialoft Pro**

[Medialoft Pro](https://codeboiler.io/wordpress/medialoft/) is a separate add-on with folders for posts, pages, products and other content types, folders per user, folder colours, sorting and search, import from other folder plugins, and download a folder as a zip. Everything above stays free.

== Installation ==

1. Install Medialoft from Plugins → Add New, or upload the zip and activate it.
2. Open Media → Library. The folder tree is on the left.
3. Click "New folder", give it a name, and drag files onto it.

Settings are under Settings → Medialoft.

== Frequently Asked Questions ==

= Does Medialoft move my files? =

No. Folders are a taxonomy (like categories). Files stay where WordPress put them and every file address stays the same.

= What happens if I turn Medialoft off? =

The tree goes away and everything else stays as it was. Turn it back on and your folders are still there.

= What happens when I delete a folder? =

Its files stay in the media library and move to Uncategorised. Its subfolders move up one level.

= Can a file be in two folders? =

No, a file sits in one folder (or in none). That keeps "Uncategorised" and the counts honest.

= Who can use folders? =

Anyone who can upload files (Authors and up, by default) can see the tree, make folders and move their files.

= Does it delete anything when I delete the plugin? =

Only if you turn on "Delete folders and settings" under Settings → Medialoft. Files are never deleted.

= Does it work with the block editor? =

Yes. The folder tree shows in the media window of the Image, Gallery, Cover, Media & Text and other blocks, and in "Set featured image".

== Screenshots ==

1. The Media Library grid view with the folder tree.
2. Dragging files onto a folder.
3. The folder tree in the block editor's media window.
4. The list view: bulk "Move to folder" and the tree.
5. Folder actions: new subfolder, rename and delete (drag a folder to move it).
6. Settings → Medialoft.

== Changelog ==

= 0.1.0 =
* First release: folder tree in the Media Library grid and list views and in the media window, nested folders, drag and drop, bulk move, counts, uploads into the open folder, Folder field in file details, settings.

== Upgrade Notice ==

= 0.1.0 =
First release.
