# CSV import preview

On the transactions page, select **Prévia de importação CSV**. Upload a UTF-8 file from the app's **Exportar CSV** action (256 KiB and 1,000 records per preview). A header-only export is accepted. Bank CSV layouts and Excel files are not supported.

The preview displays recognized fields, validation errors, and possible duplicates. Duplicate warnings are exact matches by date, type, category text, and amount, either in the same file or in your own transaction history. Identical records can be legitimate, so no rows are discarded. A leading spreadsheet-protection apostrophe can be ambiguous; the preview preserves it and asks you to check it.

This step does not save transactions or categories. There is no confirmation or write endpoint.
