# Verification report

## Completed checks

- PHP syntax check passed for every PHP file using the installed PHP 8.5 CLI.
- `database/mydreamhouse.sql` and `database/schema.sql` match their pre-change backup copies byte for byte.
- Static review confirmed role detection checks Customer, Builder, Agency, and Admin credentials; the shared registration form offers only Customer, Builder, and Agency.
- Static review confirmed cross-role email checks are applied to public registration, Admin account management, profile changes, and first Admin setup.
- Public property listing/search and details pages read from the database; enquiry links retain the selected property through Customer login or registration.
- Builder/Admin photo upload code enforces up to 30 JPG/PNG photos per society and stores them as Property Documents rows; the public image endpoint serves only validated Property Image records. The public gallery supports smooth scrolling, touch swipes, and previous/next controls.
- Static scope scan confirmed `b_password` is used for Builder authentication, while `i_message`, chatbot code, Admin registration, and undocumented inquiry/unit status options are not used.
- Review confirmed that builder inquiry pages are removed and builder property/document queries are scoped through `constructs`.
- Review confirmed that agency inquiry records and linked property names are scoped through `deals_with`.
- New document storage resolves outside Apache's document root; downloads require an authorized role and linked record.

## Environment limits

- No SQL was executed, and no database CRUD flow was run.
- The temporary PHP server launch for an HTTP smoke check was rejected, so login and registration responses were not observed. Logins, role redirects, and CRUD should be verified after MySQL is configured locally.
- The current PHP CLI has PDO MySQL and Fileinfo enabled. ZipArchive is installed as a DLL but disabled in `php.ini`; enable `extension=zip` and restart Apache before accepting DOCX uploads.

## Local verification checklist

After importing the database and creating the first Admin account:

1. Log in as Admin and create Customer, Builder, and Agency records.
2. Browse properties while logged out and while signed in; search by name, address, and type; open a property and review its units and linked records.
3. Register one Customer, one Builder, and one Agency through the shared registration page; verify Admin is not offered as a public role and duplicate emails across roles are rejected.
4. Log in from the role-free login form and verify each unique email/password pair reaches the matching role dashboard.
5. Verify a visitor can return to the selected property’s inquiry form after Customer login/registration; verify Builder and Agency cannot submit Customer inquiries.
6. Verify Admin can create, view, update, and delete the six record groups in the DFD, subject to foreign-key references.
7. Verify Customer can maintain only its own details and inquiries, and can link an inquiry to multiple properties.
8. Verify Builder access is limited to properties linked through `constructs`, their individual properties, and their documents/photos.
9. Verify Agency access is limited to inquiries connected through properties linked in `deals_with`.
10. Verify inquiry statuses are Pending and Resolved; individual-property statuses are Available, Sold, and Rented; furnishing and legal document types use the approved options.
11. Upload up to 30 JPG/PNG photos to a society, including across multiple uploads; verify a 31st is rejected, invalid MIME/extension pairs and files over 5 MB are rejected, and only Property Image rows are publicly viewable.
12. Upload a supported legal document, confirm a direct storage URL is denied, and confirm authorized download works.
13. Verify deleting a property removes its dependent individual properties, documents, and junction rows while retaining inquiry rows and their customer references.
