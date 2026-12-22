# Financial calendar: manual QA

## Scope

PR #28 adds an authenticated, read-only monthly calendar for recorded transactions. It shows the signed-in account's daily income and expenses, the net movement for the selected month, a link to history filtered to a single day, and a shortcut to the dashboard chart filtered to the selected month. Recurring transactions, expected income, due dates, and reminders are out of scope. CSV preview must not create transactions.

## Setup

Use the `feat/financial-calendar` branch, a disposable local database, and a new account with no transactions. Do not use real financial data. Record the commit you tested.

## Three checks

1. **Establish a baseline.** Record one expense under `Educação` for **R$ 20,05** on **29/02/2028**. Open **Calendário** and select February 2028. Day 29 must show one transaction. The monthly summary must show income of R$ 0,00, expenses of R$ 20,05, and a negative result of R$ 20,05. Choose **Ver gráfico deste mês** and confirm the dashboard uses 01/02/2028–29/02/2028 and the same totals.
2. **Preview the CSV below.** Save it as UTF-8, then open **Prévia de importação CSV** and select **Gerar prévia**. The expense must be flagged as a possible duplicate. The `Bônus` income must be displayed in the preview only.

```csv
Data;Tipo;Categoria;Valor (BRL)
2028-02-29;Despesa;Educação;20,05
2028-02-29;Receita;Bônus;30,15
```

3. **Verify the calendar and history.** Return to February, select day 29, and choose **Ver lançamentos**. The calendar's count and totals must match step 1. The history must use **29/02/2028** as both filter dates and contain exactly one `Educação` expense for R$ 20,05, with no `Bônus` entry. Repeat only this navigation in a narrow viewport: the menu, month picker, chart shortcut, day and history link must remain usable without horizontal page scrolling.

## Approval criteria and risks

- Approve manual QA only if all three checks pass. Block integration if totals or counts change after preview, history uses another date, a preview row is saved, or a required control is inaccessible on a narrow screen.
- The leap day and decimal-comma amounts exercise date and cent-level accuracy; the CSV tests the boundary between preview and persistence. Automated tests already cover account isolation, the local month boundary, invalid months, and desktop/mobile Chromium. See the [calendar CI baseline](https://github.com/NatanLuz/meu-saldo-certo/actions/runs/49828133898) for SQLite, MySQL 8 and MariaDB 11.8.
- If `main` changes before integration (including if security PR #30 lands first), recheck the final combined commit in CI. This checklist does not record a manual pass or authorize a merge.
