# MyDreamHouse

PHP and MySQL/MariaDB application for the role processes and relationships in the project DFD and relational model.

## Requirements

- PHP 8.1 or later with PDO MySQL, Fileinfo, and ZipArchive (ZipArchive is needed to accept DOCX uploads)
- MySQL or MariaDB
- Apache through XAMPP, WAMP, or Laragon

## Local setup

1. Copy the `mydreamhouse` folder into the web server document root, such as `C:\xampp\htdocs\mydreamhouse`.
2. For a fresh install, import `database/schema.sql` in phpMyAdmin. It creates the `mydreamhouse` database and includes the approved `builder.b_password` column required for Builder login. Both original SQL files remain unchanged.
3. Select the `mydreamhouse` database in phpMyAdmin and import `database/migration_property_video_agency_contact.sql` once. It adds the optional YouTube URL and agency phone fields required by the property contact/video display. Do not import this migration a second time.
4. Set `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`, and `BASE_URL` in `config/config.php` for your local installation.
5. In XAMPP's `php.ini`, enable `extension=zip` if it is commented out, set `upload_max_filesize = 5M` and `post_max_size = 6M`, then restart Apache. This enables DOCX validation and permits the documented 5 MB upload limit.
6. Ensure the PHP/Apache account can write to `mydreamhouse-private-uploads`, located one directory above Apache's document root (for XAMPP, beside `htdocs`). The folder is created when a file is first uploaded. Keep it outside the document root.
7. Open `http://localhost/mydreamhouse/setup/create_admin.php` once to create the first Admin account. After setup, remove or disable the `setup` directory.
8. Open `http://localhost/mydreamhouse/`. Use **Register** to create a Customer, Agency, or Builder account, or log in with the Admin account created during setup.

`database/schema.sql` also includes `inquiry.i_message`, which is not part of the approved relational model; the application does not read or write it. `database/mydreamhouse.sql` lacks `builder.b_password`, so use `schema.sql` for a fresh install. If you already have data in a database created from `mydreamhouse.sql`, do not import the full `schema.sql` over it; that database needs the approved column added separately before Builder login can work. Existing Builder records with an empty password must have one set by Admin before those accounts can log in.

The public site lists live property records for visitors and signed-in users. Search matches property name, address, or type. Property details show the society and its individual properties. Login automatically identifies the role by checking the submitted email and password across Customer, Builder, Agency, and Admin accounts. Public registration is available only for Customer, Builder, and Agency. The application enforces one email address across all roles when registering, editing a profile, or managing accounts as Admin.

Only Customer accounts can send enquiries. A visitor who chooses Enquire is sent to login or Customer registration and then returned to that property’s enquiry form. Builders can upload up to 30 JPG/PNG photos per society from **Property photos**, in one or more uploads. The database has no property-level photo relationship, so each society’s photos are stored against its first individual property through the existing `property_documents` relationship, then displayed at society level. The gallery can also show a validated YouTube video link entered while managing the property. Builders and Admin can associate one or more agencies with a property; public property details show a direct call button for each linked agency that has a phone number. Agency phone numbers are managed through Agency registration/profile and Admin account management. Agencies can search their inquiry records and call only customers who submitted inquiries about their linked properties; the application does not track general page visitors.

## Document files

New document files are stored outside the public web folder. The database records the file path in `property_documents`; downloads go through `download.php`, which checks the signed-in Admin or the Builder connected through `constructs`. Legal document uploads allow PDF, JPG, PNG, DOC, and DOCX, with an extension and MIME check and a 5 MB size limit. The document type field uses Sale Deed, Agreement, and Tax Receipt. Society photos use a separate upload screen and the existing Property Documents table; public image delivery exposes only records marked `Property Image` after checking their image content.

The existing `uploads` folder is denied direct access by `.htaccess` for Apache. Existing stored files in that folder can still be returned through the authorized download route.

## Role processes

- **Admin:** customer, builder, agency, inquiry, property, and individual-property/document management.
- **Customer:** self-registration, own customer details and inquiries; properties are selected within the inquiry form.
- **Builder:** self-registration and login using the hashed `b_password`; manage own builder details, properties connected through `constructs`, their individual properties, and their documents.
- **Agency:** self-registration, own agency details, and inquiries related through `deals_with`.

The application keeps the existing 11 database tables, keys, and relationships. The separate migration adds only two nullable columns (`property.p_video_url` and `agency.ag_contact_no`); it creates no tables or relationships. The application does not execute migrations automatically. Marketing pages, OTP, chatbot, visitor tracking, and payment features are not included.
