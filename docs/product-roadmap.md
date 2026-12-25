# Meu Saldo Certo roadmap

Keep one Laravel application with Blade, Chart.js, and the existing SQL database options. Prefer changes that help someone manage their spending over changes made only to expand the stack.

| Stage | Scope |
| --- | --- |
| Understand spending | Monthly comparison, printable report, and automatic insights from verified totals. Improve dashboard charts and mobile readability as part of this work. |
| Plan spending | Monthly category budgets and progress, then in-app threshold alerts. Start with fixed limits; add savings goals as a distinct feature. |
| Find and organize transactions | Extend the date filter with description, category, and amount search. Add optional tags without replacing categories. |
| Look ahead | Start with a read-only financial calendar: daily totals from recorded transactions and links to the matching history. Plan recurring transactions, expected income, due dates, and reminders separately, with duplicate prevention and a way to confirm or correct planned entries. |
| Import historical data | CSV first, then evaluate Excel. Preview rows, validate Brazilian decimals and dates, and show errors before saving. |
| Explain with AI | Prototype optional natural-language explanations using synthetic data and a local model. Calculate totals in Laravel, keep the rule-based fallback, and test that model text does not change the figures. |

## Release checks

- Preserve account isolation, cent-level accuracy, comparable date windows, and Portuguese formatting.
- Exercise desktop and mobile layouts, including the existing dark mode. Use synthetic data in automated checks.
- Before using real data on a free host, verify HTTPS, password-reset delivery, and backup restoration.
- Do not send transaction descriptions or raw financial records to an external model. A public AI feature needs a privacy review, opt-in, and predictable cost before deployment.
