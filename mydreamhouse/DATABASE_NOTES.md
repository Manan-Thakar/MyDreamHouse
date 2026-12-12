# Database reference notes

## Implementation source

The application follows the Relational Model and `database/mydreamhouse.sql` for table names, columns, keys, and foreign keys. The two original SQL files and the supplied diagrams/documentation are preserved unchanged. No migration has been added or run.

## Attribute differences recorded in the references

| Topic | Relational Model / `mydreamhouse.sql` | Entity Sets / Data Dictionaries |
|---|---|---|
| Admin key | `ad_id` | Entity Sets and PDF dictionary use `A_id`; Word dictionary uses `Ad_id` |
| Admin address and contact | Not present | Entity Sets list `A_address` and `A_ContactNo` |
| Agency password and employee count | `ag_password`, `ag_employee_no` | Not present in Entity Sets or either dictionary |
| Builder password | Not present | Word dictionary lists `B_pass VARCHAR(255) NOT NULL`; PDF dictionary and Entity Sets omit it |
| Inquiry message | Not present | Omitted from Entity Sets and both dictionaries; `schema.sql` alone adds nullable `i_message TEXT` |
| Customer link on Inquiry | `inquiry.c_id` | Omitted from the attribute lists |
| Property link on Individual Property | `individual_property.p_id` | Omitted from the attribute lists |
| Individual Property link on Property Documents | `property_documents.indi_property_id` | Omitted from the attribute lists |
| Customer name | SQL `VARCHAR(30) NOT NULL` | Word/PDF dictionary also use 30, but `schema.sql` uses `VARCHAR(100) NULL` |
| Customer contact | SQL `VARCHAR(10) NULL` | Dictionary uses 14 and marks it not null |
| Customer email/password | SQL uses `VARCHAR(255)` | Dictionary gives email length 40; PDF password length 50; Word password type TEXT |
| Builder contact/email | SQL contact is `VARCHAR(15)`, email `VARCHAR(255)` | PDF and Word specify different shorter contact/email lengths |
| Individual house number | SQL `VARCHAR(20)` | Dictionary `VARCHAR(3)` |
| Individual price | SQL `DECIMAL(15,2)` | Dictionary `DECIMAL(8)` without scale |
| Individual area | SQL `DECIMAL(10,2)` | Dictionary `DECIMAL(4,2)` |
| Inquiry status | SQL column `VARCHAR(30)` | Dictionary values are Pending and Resolved; current implementation uses only those |
| Individual-property status | SQL column `VARCHAR(30)` | Dictionary values are Available, Sold, and Rented; current implementation uses only those |
| Furnishing | SQL column `VARCHAR(30)` | Dictionary values are Furnished and Unfurnished; current implementation uses only those |
| Document type | SQL column `VARCHAR(50)` | Dictionary examples are Sale Deed, Agreement, and Tax Receipt; current implementation offers only those |
| Property photos | The existing document entity can store multiple file rows against an individual property | The approved app requirement adds `Property Image` as an application value; it uses the existing `document_type` column and creates no table or relationship |

The SQL column lengths and nullable rules are retained. Fields found only in the Entity Sets or dictionaries are not added to the application’s forms or database.

## Relationship discrepancy

The ER association sheet differs from Mapping Cardinalities: it connects Property Documents directly to Property and connects Agency to Individual Property. Mapping Cardinalities, the Relational Model, and the SQL foreign keys agree on these relationships:

- `deals_with`: Agency ↔ Property, M:N
- `constructs`: Builder ↔ Property, M:N
- `individual_property.p_id`: Property → Individual Property, 1:M
- `property_documents.indi_property_id`: Individual Property → Property Documents, 1:M
- `inquiry.c_id`: Customer → Inquiry, 1:M
- `inquiries_about`: Inquiry ↔ Property, M:N

The application follows those six relationships and ignores the conflicting ER association entries, as approved.

## Builder login decision

The DFD includes Builder Login. The Relational Model, Entity Sets, PDF dictionary, and `mydreamhouse.sql` have no builder password. The Word dictionary lists `B_pass VARCHAR(255) NOT NULL`; `schema.sql` separately adds `b_password VARCHAR(255) NULL`. The project owner approved using `b_password` from `schema.sql` for Builder authentication.

Admin sets a hashed password when creating a Builder and can reset it by editing that Builder. Builders can update their own password. Existing Builder rows with a null password must have one set by Admin before login. The application does not use `i_message`. No migration was added or run, and both original SQL files remain unchanged.
