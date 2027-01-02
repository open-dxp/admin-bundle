# Changelog

## 1.6.0
- [BUGFIX] Hardening: the table editable escapes cell values in the editmode and shows HTML as text, as the frontend does
- [BUGFIX] The version comparison of a data object shows the localized fields of field collections and object bricks and the values of classification stores by their type in both columns, a video as a thumbnail and a password as a mask. It marks changed localized fields of object bricks and no longer marks unchanged empty localized fields of field collections
- [BUGFIX] The version comparison of a data object shows field collection items that were added or removed with an empty column on the other side
- [NEW FEATURE] The parameters of a sent email can be copied into the test email of an email document. Elements and lists are restored, an element only when the admin may view it
- [ENHANCEMENT] A parameter row of the test email can be deleted
- [BUGFIX] Resending an email restores lists nested in lists. A parameter whose element class no longer exists stays empty instead of failing the resend
- [BUGFIX] The parameters of a sent email and of a test email show their values as text instead of rendering HTML
- [BUGFIX] Dashboard columns with disabled portlets show their other portlets
- [BUGFIX] Changing a dashboard keeps its disabled portlets
- [BUGFIX] Moved dashboard portlets keep their place after a reload
- [BUGFIX] Portlets of dashboards created in the perspective editor can be moved, configured and removed
- [ENHANCEMENT] The test email dialog ignores the To, Cc and Bcc addresses of the selected email document. Unticking the new checkbox sends the test email to them as well
- [BUGFIX] Object, asset and translation grids and their exports no longer repeat or skip rows when the sorted column has equal values
- [ENHANCEMENT] Object relation fields and element trees load with fewer database queries
- [ENHANCEMENT] Bundles can filter and change the list of notes and events. See [Note Events](docs/10_Extension_Points/01_Events.md#note-events)
- [BUGFIX] Email blocklist keeps special characters in addresses and rejects invalid ones
- [DEPRECATION] `opendxp.helpers.sanitizeEmail()` is deprecated and will be removed in 2.0, use `Ext.util.Format.htmlEncode()` to print an address instead
- [BUGFIX] Usage log contains no passwords and no form data
- [BUGFIX] Creating, editing and removing a site needs the `sites` permission, as the document tree already requires
- [BUGFIX] Creating, linking and unlinking a translation needs the `view` right on both documents
- [BUGFIX] Workflow transitions, tags, notes, locks, the recycle bin and the main document of a page check the rights on the element
- [BUGFIX] Copying assets, documents and data objects needs the `view` right on the source. Pasting recursively skips elements without it
- [BUGFIX] Sorting the children of a data object needs its `settings` right
- [BUGFIX] Element trees respect workspace rights and workflows for view, settings, rename, publish, unpublish, delete and paste

## 1.5.10
- [SECURITY] [FOLLOW-UP] [OPENDXP-SA-2026-080] The email log shows the login link of lost password and invitation mails as `***`
  1. Delete the entries with the subjects "OpenDXP lost password service" and "OpenDXP login invitation for …" from the email log, or wait 24 hours until their links have expired.
  2. Only if a listener of the lost password event sends its own mail: call `addSensitiveValues()` on that mail with the login URL of the event.
- [SECURITY] [OPENDXP-SA-2026-082] Lost password and invitation links ask for the second factor

## 1.5.9
- [BUGFIX] Asset update request applies only filename and parent
- [BUGFIX] A select with dynamic options strips HTML from the options it reloads on focus, as it does on the first load
- [BUGFIX] The preview of a data object with the main site selected hands the main site to the link generator. It handed the first site before
- [BUGFIX] The delete dialog shows why an element cannot be deleted, when the element is locked or a listener of the delete info event refuses the deletion. The request failed with a `TypeError` before
- [BUGFIX] The batch edit of the object grid needs the rights of a single save. A published object needs `publish`, and setting `published` to false needs `unpublish`. With `save` alone, the batch edit changed published objects
- [BUGFIX] Replacing the contents of an element by paste needs the rights of a save. A data object or a document needs `save`, and `publish` when it is published. An asset needs `publish`. With `create` alone, the paste overwrote the element before
- [BUGFIX] Overwriting an asset by upload or zip import needs `publish` on the asset, as replacing its file does. With `create` on the folder alone, both overwrote the file before

## 1.5.8
- [BUGFIX] The user editor shows and saves key bindings of the edited user. It showed key bindings of the own user and gave them to the edited user on save
- [BUGFIX] "Reset" of key bindings in the own profile works without the `users` permission
- [BUGFIX] Ctrl+Alt+N opens notes and events only. Tag configuration moves to Ctrl+Alt+G
- [BUGFIX] The key binding Ctrl+Alt+H of the tag manager is removed. It had no action behind it
- [DEPRECATION] `opendxp.helpers.redirects` is deprecated and will be removed in 2.0. The SeoBundle registers the key binding of redirects
- [BUGFIX] Analyzing permissions of an element requires the `users` permission. It showed rights, roles and workspaces of every user to every user before
- [BUGFIX] Group search of classification stores binds allowed group ids as integers
- [BUGFIX] "Use current player position as preview" with the player at 0:00 sets the first frame of the video as its preview image. It set the frame at a third of the video before
- [BUGFIX] An admin can no longer delete a user folder that holds the own user
- [BUGFIX] Converting a document needs the publish permission on it and accepts only a document type
- [BUGFIX] The key list of the classification store reads the given key and group ids as numbers
- [BUGFIX] A zip download and a zip import accept only the job id the admin created. The zip download needs the view permission on its asset
- [BUGFIX] The PHP operator of the grid unserializes a value without creating its objects
- [BUGFIX] Logging out releases the edit locks of the session and dispatches `AdminEvents::LOGIN_LOGOUT`. Neither happened before
- [BUGFIX] Key and path filters in the object grid and text filters in the asset grid match `_` and `%` literally
- [BUGFIX] A relation field in a block accepts data object folders in every block item. Only the first item accepted them before

## 1.5.7
- [ENHANCEMENT] An auto save of a data object passes `isAutoSave` in the params of `getDataFromEditmode()`. A field can keep its stored value while the editor still fills it in
- [BUGFIX] The preview of a video whose conversion failed says that the preview is not available. It failed with an error in debug mode before
- [BUGFIX] After a batch edit, append or remove of the selected rows, a grid stays on its page. It went back to page 1 before

## 1.5.6
- [ENHANCEMENT] The advanced settings of an image thumbnail have "Use CropBox": the pages of a PDF render inside their CropBox, the visible page area, instead of their MediaBox. It requires OpenDXP 1.5.5

## 1.5.5
- [SECURITY] [OPENDXP-SA-2026-027] The public route that serves a rendered version diff hands out only the diff files, not every file that lies in the temp directory
- [SECURITY] [OPENDXP-SA-2026-028] Deleting or editing a version requires the `versions` permission of the element, as listing its versions already does
- [SECURITY] [OPENDXP-SA-2026-028] Publishing a version, comparing two document versions or loading a document version into the editor requires the `versions` permission of the element
- [SECURITY] [OPENDXP-SA-2026-029] Creating or updating an object brick requires the `objectbricks` permission, like importing and deleting one already does
- [SECURITY] [OPENDXP-SA-2026-030] Uploading or deleting the custom logo requires the `system_appearance_settings` permission, like changing the other appearance settings already does
- [SECURITY] [OPENDXP-SA-2026-031] Importing quantity value units requires the `quantityValueUnits` permission, like managing them in the unit proxy already does
- [ENHANCEMENT] Tabs of the object editor open faster. A text without an admin translation is looked up directly in the catalogue, instead of in a list of all its keys
- [ENHANCEMENT] A localized field with a language dropdown builds a language when it is selected, not every language when the tab opens
- [BUGFIX] The admin checks for new notifications only once the current user is loaded, so switching the browser tab while the admin starts throws no error
- [BUGFIX] A panel with an even padding gets the same padding inside its body, so its content no longer touches the edge of the white area
- [BUGFIX] An admin request that ends in a message for the user, such as a failed validation, an element that another session is editing or a configuration that cannot be written, is logged at info or warning level, no longer as a critical uncaught exception
- [BUGFIX] The log entry of a failed admin operation names the error that caused it
- [BUGFIX] The template dropdown of a document type lists the available templates

## 1.5.4
- [SECURITY] [OPENDXP-SA-2026-017] The date filter of the note list takes its property as a column name, never as SQL
- [BUGFIX] The 2FA code field shows the typed digits, and browsers no longer fill the saved password into it
- [CHORE] Check dependencies, code and commits for security issues

## 1.5.3
- [BUGFIX] Saving the own profile changes only the fields of the profile form
- [BUGFIX] Only an admin resets the 2FA of an admin
- [BUGFIX] A user can no longer delete its own user
- [BUGFIX] The YouTube preview of a video field also plays when the admin sends a strict `Referrer-Policy`, such as `same-origin`

## 1.5.2
- [BUGFIX] Trees without a root node show the whole expander of top-level folders
- [BUGFIX] The custom logo also shows when the admin storage is on S3
- [BUGFIX] Block items keep their data after an auto save
- [BUGFIX] Closing an object removes the save listener of its field collections
- [BUGFIX] Saving an object whose draft no longer fits the changes keeps the changes
- [CHORE] Require `open-dxp/opendxp` ^1.5.3

## 1.5.1
- [ENHANCEMENT] The slug field offers only the sites of its language and shows a row for every site with another prefix
- [ENHANCEMENT] The slug field shows the message of a slug generator that fails, and the object still opens
- [ENHANCEMENT] `opendxp_callout` with `opendxp_callout_info`, `opendxp_callout_warning` and `opendxp_callout_error` shows a notice in the admin. `opendxp_grid_export_warning` is deprecated and 2.0 removes it, use `opendxp_callout opendxp_callout_warning` instead
- [CHORE] Require `open-dxp/opendxp` ^1.5.1
- [BUGFIX] The image editor shows an image whose preview thumbnail is not generated yet instead of a broken image [#157](https://github.com/open-dxp/admin-bundle/issues/157)
- [BUGFIX] Correct German translation of `no_items_found`

## 1.5.0
- [SECURITY] [OPENDXP-SA-2026-005] The notification grid filters only by title and date
- [CHORE] Conflict with `open-dxp/advanced-object-search-bundle` <1.1. Its result grid uses the export routes that 1.5 removes.
- [BUGFIX] Notes on documents and on objects offer the note types configured for their own element type [#152](https://github.com/open-dxp/admin-bundle/pull/152)
- [SECURITY] [OPENDXP-SA-2026-007] The object and asset grids open a workspace only for its own path and the paths below it. A workspace on `/shop_de` does not open `/shopXde`, and a quote in the name of a workspace does not break the query [#151](https://github.com/open-dxp/admin-bundle/pull/151)
- [BUGFIX] The object and asset grids hide a closed folder also when another closed folder holds an open one [#151](https://github.com/open-dxp/admin-bundle/pull/151)
- [ENHANCEMENT] Login links use the host of the request whenever OpenDXP trusts it, also a host from `opendxp.security.trusted_hosts`. See [Domain and Host Handling](https://github.com/open-dxp/opendxp/blob/1.x/doc/02_MVC/04_Routing_and_URLs/06_Domain_and_Host_Handling.md#trusted-hosts)
- [NEW FEATURE] A data type shows its value in several grid columns with `GridColumnsInterface`. See [Adding Object Datatypes](https://github.com/open-dxp/opendxp/blob/1.x/doc/20_Extending_OpenDxp/13_Bundle_Developers_Guide/11_Adding_Object_Datatypes.md#grid-columns)
- [BUGFIX] A grid filters by a classification store key and a slug at the same time
- [BUGFIX] A grid filters a number of a classification store key between a lower and an upper bound
- [NEW FEATURE] [HIGHLIGHT] Every grid of the admin exports through one export. See [Grid Export](docs/10_Extension_Points/08_Grid_Export.md)
  > Every grid in the admin uses the same export.
- [NEW FEATURE] `GridExports::export()` runs a grid export in a test
- [NEW FEATURE] A grid export runs in the background with `opendxp_admin.background_jobs`. See [Grid Export](docs/10_Extension_Points/08_Grid_Export.md#run-exports-in-the-background)
- [BUGFIX] Progress windows stay in the bottom right corner when the browser window is resized
- [BUGFIX] A data object closed right after opening logs no error in the console
- [DEPRECATION] The grid view `patchedgridview` is deprecated. A grid uses the default view of Ext JS.
- [DEPRECATION] The navigation model `quicksearch.boundlist` is deprecated. A bound list uses the default navigation model of Ext JS.
- [CHORE] Requests from the admin no longer send the headers `X-opendxp-extjs-version-major` and `X-opendxp-extjs-version-minor`
- [NEW FEATURE] [HIGHLIGHT] A large tree folder has a bar to search its children by any part of the key and to page through children and search results [open-dxp/opendxp#228](https://github.com/open-dxp/opendxp/issues/228)
  > Large folders in the tree get a search bar. Find children by any part of their key, and page through the children and the search results.
- [CHORE] Require `openspout/openspout` ^5.0. `phpoffice/phpspreadsheet` goes with 2.0
- [CHORE] Remove the old export routes of the object, asset, email log and translation grids
- [NEW FEATURE] The URL slug field shows the prefix of its slug generator, formats what an editor types and locks a stored slug. The domain of a site slug stands next to it [open-dxp/opendxp#159](https://github.com/open-dxp/opendxp/issues/159)
- [NEW FEATURE] [HIGHLIGHT] Download the images of a folder or a selection as a ZIP of thumbnails. "Download as ZIP" in the asset tree, the folder toolbar and the list view offers "Originals" and "Thumbnails", which asks for one of the thumbnails offered for download [#128](https://github.com/open-dxp/admin-bundle/issues/128)
  > Download the images of a folder or a selection as a ZIP, either as originals or as thumbnails.
- [BUGFIX] The thumbnail download of the image detail view hands out only thumbnails that are offered for download [#128](https://github.com/open-dxp/admin-bundle/issues/128)
- [CHORE] Replace Codeception with Pest and `open-dxp/test-foundation`
- [CHORE] Require `open-dxp/opendxp` ^1.5
- [CHORE] Stop registering the payload and result classes in `src/Handler` as services. They are data objects, and a service definition for them could not be built.
- [ENHANCEMENT] The object grid counts its search as an active filter, and "Clear filters" clears the search as well [#129](https://github.com/open-dxp/admin-bundle/issues/129)
- [ENHANCEMENT] Hide the AnyGetter grid operator from users who are not admins [#28](https://github.com/open-dxp/admin-bundle/issues/28)
- [BUGFIX] Opening a deeplink works in a long running process, for example FrankenPHP in worker mode.
- [BUGFIX] In a long running process, every session keeps its own CSRF token.
- [DEPRECATION] Printing the Twig global `csrfToken` outside the admin is deprecated. It throws an exception in 2.0.
- [DEPRECATION] Building the AnyGetter grid operator without a `user` in its context is deprecated. It throws an exception in 2.0.
- [BUGFIX] A classification store key takes only a name that is valid for a data object field [#126](https://github.com/open-dxp/admin-bundle/pull/126)
- [BUGFIX] The grids of the classification store configuration show why a change could not be saved and take the change back [#126](https://github.com/open-dxp/admin-bundle/pull/126)
- [BUGFIX] A page that inherits its content from a content main document keeps that content when it is saved [#135](https://github.com/open-dxp/admin-bundle/pull/135)

## 1.4.3
- [BUGFIX] Object grid now applies the requested grid language before the listing is loaded and before inline edits are saved (regression from #91) [#122](https://github.com/open-dxp/admin-bundle/issues/122)
- [BUGFIX] Object grid batch editing now saves localized fields in the requested grid language instead of the admin UI language. Localized classification store keys edited with grid language "default" are stored under "default" again (regression from #91). Batch append and remove on classification store keys now read the existing value in the requested language [#122](https://github.com/open-dxp/admin-bundle/issues/122)

## 1.4.2
- [ENHANCEMENT] Comply with OpenStreetMap tile and Nominatim usage policies [#118](https://github.com/open-dxp/admin-bundle/pull/118)
- [ENHANCEMENT] One-time login links (lost password, user invitation, token login) now use the requested host if it belongs to a registered site, instead of always the configured main domain. Unknown hosts fall back to the general host resolver, so the `Host` header cannot be used to poison the links. [#119](https://github.com/open-dxp/admin-bundle/pull/119)
- [ENHANCEMENT] Hide error box on login UI if error is empty or not set [#120](https://github.com/open-dxp/admin-bundle/pull/120)

## 1.4.1
- [ENHANCEMENT] Refine grid logic with strict comparisons and column auto-sizing adjustments [#112](https://github.com/open-dxp/admin-bundle/pull/112)
- [BUGFIX] Prevent passing `rid` on scratch user creation [#109](https://github.com/open-dxp/admin-bundle/pull/109)
- [BUGFIX] Clean up leftover rows of the previous document type during type conversion [#113](https://github.com/open-dxp/admin-bundle/pull/113)
- [BUGFIX] Use the document tree instead of pretty URLs for the move collision check, so a document is no longer blocked by its own pretty URL [#114](https://github.com/open-dxp/admin-bundle/pull/114)
- [BUGFIX] Tolerate empty / non-integer `oid` query parameter in `getClassDefinitionForColumnConfig` (regression from #91) [#115](https://github.com/open-dxp/admin-bundle/pull/115)

## 1.4.0
- [NEW FEATURE] Replace controller logic with dedicated handler and service classes (CQRS-Lite) [#91](https://github.com/open-dxp/admin-bundle/pull/91)
- [NEW FEATURE] Add "use original recipients" option, fix resend and forward recipients [#102](https://github.com/open-dxp/admin-bundle/pull/102)
- [NEW FEATURE] Add CSV export for email logs [#104](https://github.com/open-dxp/admin-bundle/pull/104)
- [NEW FEATURE] Add email log cleanup to the global email log panel [#105](https://github.com/open-dxp/admin-bundle/pull/105)
- [ENHANCEMENT] Introduce system_uuid & centralize system identity handling [#106](https://github.com/open-dxp/admin-bundle/pull/106)
- [BUGFIX] Notification undefined elmentId [#100](https://github.com/open-dxp/admin-bundle/pull/100)
- [BUGFIX] Handle root path in `optimizedConcatNotLike` [#101](https://github.com/open-dxp/admin-bundle/pull/101)
- [BUGFIX] Fix typo in target group editable selection [#103](https://github.com/open-dxp/admin-bundle/pull/103)

## 1.3.5
- [BUGFIX] Fix missing OpenDXP CSS vars [#99](https://github.com/open-dxp/admin-bundle/pull/99)
- [BUGFIX] Add guards for read/get operations in controllers and assets [#94](https://github.com/open-dxp/admin-bundle/pull/94)

## 1.3.4
- [CHORE] Remove unused grid configuration processing logic from DataObjectController [#89](https://github.com/open-dxp/admin-bundle/pull/89)
- [BUGFIX] Resolve persistent thumbnail spinners in asset folder preview [#90](https://github.com/open-dxp/admin-bundle/pull/90)
- [BUGFIX] Standardize Content-Disposition header formatting across controllers [#92](https://github.com/open-dxp/admin-bundle/pull/92)
- [ENHANCEMENT] Add stricter unserialize options; refactor variable naming in TranslationController [#88](https://github.com/open-dxp/admin-bundle/pull/88)
- [ENHANCEMENT] Added css color variables prefix [@cbl6499](https://github.com/open-dxp/admin-bundle/pull/87)

## 1.3.3
- [ENHANCEMENT] Add forceResize checkbox to video thumbnail settings [#82](https://github.com/open-dxp/admin-bundle/pull/82)
- [BUGFIX] Executing workflow transitions [#80](https://github.com/open-dxp/admin-bundle/pull/80)
- [BUGFIX] Array thumbnail parameter in getImageThumbnailAction [#78](https://github.com/open-dxp/admin-bundle/pull/78)
- [BUGFIX] Remove duplicate AdminExtension service definition from services.yaml [#84](https://github.com/open-dxp/admin-bundle/pull/84)

## 1.3.2
- [BUGFIX] Remove redundant translation cache clearing from TranslationController [#67](https://github.com/open-dxp/admin-bundle/pull/67)
- [BUGFIX] Ue new documentation URLs in toolbar links [#70](https://github.com/open-dxp/admin-bundle/pull/70)
- [BUGFIX] Fix invalid infinite loop detection when linking to another type of element in document link [#74](https://github.com/open-dxp/admin-bundle/pull/74)
- [ENHANCEMENT] PHP 8.5 support added [#76](https://github.com/open-dxp/admin-bundle/pull/76)
- [ENHANCEMENT] Remove POEditor support and and normalize translation files [#75](https://github.com/open-dxp/admin-bundle/pull/75)
- [ENHANCEMENT] Update admin UI styles, adjust notification and avatar elements for improved alignment [#72](https://github.com/open-dxp/admin-bundle/pull/72)

## 1.3.1
- [BUGFIX] Add guard clause to prevent rendering site settings without a valid site

## 1.3.0
- [NEW FEATURE] Site custom settings [#61](https://github.com/open-dxp/admin-bundle/pull/61)
- [ENHANCEMENT] Replace SystemSettingsConfig usage with GeneralHostResolver in LoginController and UserController [#62](https://github.com/open-dxp/admin-bundle/pull/62)

## 1.2.3
- [BUGFIX] Translations: Fix data request - streamline filtering and improve readability [#50](https://github.com/open-dxp/admin-bundle/pull/50)
- [BUGFIX] Correct languages when creating admin translation (#53) [#54](https://github.com/open-dxp/admin-bundle/pull/54)
- [ENHANCEMENT] Refactor SQL queries: enforce parameterized bindings and consistent style [#49](https://github.com/open-dxp/admin-bundle/pull/49)
- [CHORE] Strict equality checks across admin bundle [#55](https://github.com/open-dxp/admin-bundle/pull/55)
- [CHORE] Update constant declarations to use type hints and visibility modifiers [#56](https://github.com/open-dxp/admin-bundle/pull/56)

## 1.2.2
- [CHORE] Update branding names [#45](https://github.com/open-dxp/admin-bundle/pull/45)
- [CHORE] Remove outdated references to GitHub issues and comments. [#46](https://github.com/open-dxp/admin-bundle/pull/46)
- [BUGFIX] Fixed saving email documents (#47) [#48](https://github.com/open-dxp/admin-bundle/pull/48)

## 1.2.1
- [CHORE] Update Rector configuration: add ForeachItemsAssignToEmptyArrayToAssignRector and update comments [#37](https://github.com/open-dxp/admin-bundle/pull/37)
- [CHORE] Apply changes from upstream [#40](https://github.com/open-dxp/admin-bundle/pull/40)
- [ENHANCEMENT] Various Ext JS Improvements [#38](https://github.com/open-dxp/admin-bundle/pull/38)
- [CHORE] Replace `$request->get()` [#39](https://github.com/open-dxp/admin-bundle/pull/39)
- [BUGFIX] #41 Fix CSS outline property value [#42](https://github.com/open-dxp/admin-bundle/pull/42)
- [BUGFIX] Fix outline property in editmode.css [#43](https://github.com/open-dxp/admin-bundle/pull/43)
- [CHORE] Update BC layer comment to reflect OpenDxp 2.0 target [#44](https://github.com/open-dxp/admin-bundle/pull/44)

## 1.2.0
- [ENHANCEMENT] UI refactoring [#25](https://github.com/open-dxp/admin-bundle/pull/25)
- [ENHANCEMENT] Removed hover icon color styling for main navigation [#26](https://github.com/open-dxp/admin-bundle/pull/26)
- [NEW FEATURE] Video overlay: poster image, title description for every type [#24](https://github.com/open-dxp/admin-bundle/pull/24)
- [CHORE] PHPStan 2 [#30](https://github.com/open-dxp/admin-bundle/pull/30)
- [CHORE] Apply Rector Fixes with coverage level 0 [#32](https://github.com/open-dxp/admin-bundle/pull/32)
- [CHORE] Add changes from upstream (1.x <- 1.7.15) [#27](https://github.com/open-dxp/admin-bundle/pull/27)
- [CHORE] Adjust Test Setup [#34](https://github.com/open-dxp/admin-bundle/pull/34)
- [CHORE] Update ClassController & SettingsController [#36](https://github.com/open-dxp/admin-bundle/pull/36)
- [CHORE] Remove dark scheme from root [#35](https://github.com/open-dxp/admin-bundle/pull/35)
- [CHORE] Replace custom utilities with reusable helper methods across admin bu… [#33](https://github.com/open-dxp/admin-bundle/pull/33)

## 1.1.2
- [BUGFIX] Fix infinite spinner when moving objects in the tree ([#22](https://github.com/open-dxp/admin-bundle/pull/22))
- [CHORE] Retrieved changes from base: 1.7.14

## 1.1.1
- [CHORE] Retrieved changes from base: 1.7.12, 1.7.13

## 1.1.0
- [CHORE] Update package name [#9](https://github.com/open-dxp/admin-bundle/pull/9)
- [CHORE] Update core dependency constraint [#10](https://github.com/open-dxp/admin-bundle/pull/10)
- [CHORE] Update README.md [#11](https://github.com/open-dxp/admin-bundle/pull/11)
- [CHORE] Introduce composer alias [#12](https://github.com/open-dxp/admin-bundle/pull/12)

## 1.0.0
- [NEW FEATURE] Initial release
- [CHORE] Test [#1](https://github.com/open-dxp/admin-ui-classic-bundle/pull/1)
- [CHORE] Adopt latest changes from base [#2](https://github.com/open-dxp/admin-ui-classic-bundle/pull/2)
- [ENHANCEMENT] PHP 8.4 & Symfony 7.3 [#3](https://github.com/open-dxp/admin-ui-classic-bundle/pull/3)
- [ENHANCEMENT] Adopt layout changes [#4](https://github.com/open-dxp/admin-ui-classic-bundle/pull/4)
- [BUGFIX] Fixes [#5](https://github.com/open-dxp/admin-ui-classic-bundle/pull/5)
- [CHORE] Fix tests [#6](https://github.com/open-dxp/admin-ui-classic-bundle/pull/6)
