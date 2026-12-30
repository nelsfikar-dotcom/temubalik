# AGENT INSTRUCTIONS — TEMUBALIK

## 1. PROJECT OVERVIEW

Project Name: TemuBalik  
Project Type: Campus Lost & Found Information System  
Technology: Native PHP, MySQL, HTML, CSS, JavaScript.

This project helps university students report lost and found items, search for items, and submit claims to recover their belongings.

IMPORTANT:
- Use Native PHP and MySQL.
- Do not migrate to Laravel, React, Vue, or other frameworks.
- Maintain the existing project architecture.

## 2. MANDATORY DESIGN REFERENCES

Before creating or modifying any user interface, you MUST read:

1. `design.md`
2. `design/stitch/` — Google Stitch design references.
3. All relevant `screen.png` files.
4. All relevant `code.html` files.

These references are the primary source of truth for the application's visual design.

Do not create a different design when an explicit reference already exists.

## 3. DESIGN IMPLEMENTATION RULES

Follow the Stitch references as closely as possible.

Maintain consistency in:
- Colors and design tokens.
- Typography and font sizes.
- Spacing and alignment.
- Page layouts.
- Sidebar and navigation.
- Buttons and form elements.
- Cards and data tables.
- Icons and status badges.
- Border radius and shadows.

Additional requirements:
- Implement responsive layouts for desktop, tablet, and mobile.
- Use reusable PHP components where appropriate.
- Maintain consistent visual hierarchy.
- Do not introduce unnecessary animations or decorative elements.
- Do not invent unsupported application features.

## 4. EXISTING APPLICATION RULES

The existing project contains PHP pages, database configuration, reusable components, and application logic.

You MUST:
- Inspect existing files before modifying them.
- Preserve existing functionality.
- Preserve database schema and relationships.
- Preserve authentication and authorization.
- Use PDO prepared statements for database queries.
- Maintain existing form processing and validation.
- Keep business logic separate from presentation where practical.
- Avoid unnecessary file duplication.

NEVER:
- Delete existing functionality without permission.
- Change database structure without a clear requirement.
- Replace the existing technology stack.
- Rewrite the entire application unnecessarily.
- Modify unrelated files.

## 5. IMPLEMENTATION WORKFLOW

Before coding:
1. Read this AGENTS.md file.
2. Inspect the project structure.
3. Read design.md.
4. Inspect the relevant Stitch references.
5. Identify the corresponding PHP files.
6. Understand the existing functionality.

During implementation:
1. Follow the Stitch design reference.
2. Adapt the HTML structure into the existing PHP application.
3. Reuse existing components and CSS where possible.
4. Preserve PHP functionality and database integration.
5. Keep changes limited to the requested scope.

After implementation:
1. Compare the result against the Stitch screenshots.
2. Check desktop and mobile responsiveness.
3. Verify navigation and interactive elements.
4. Verify forms and database operations.
5. Check for PHP and browser errors.
6. Report all modified and created files.

## 6. PAGE MAPPING

Use the following initial mapping as a guide. Verify actual filenames before making changes.

| Stitch Reference | Existing PHP Page |
|---|---|
| Beranda | index.php |
| Login | login.php |
| Register | register.php |
| Dashboard Mahasiswa | dashboard.php |
| Buat Laporan | report_create.php |
| Detail Barang | report_detail.php |
| Ajukan Klaim | claim_create.php |
| Dashboard Admin | admin.php |
| Daftar Barang | index.php or relevant listing page |
| Kelola Laporan | admin.php or relevant admin section |
| Kelola Klaim | admin.php or relevant admin section |

Do not create duplicate pages if the existing application already handles the functionality.

## 7. COMMUNICATION AND REPORTING

Before implementing a large change:
- Explain the planned modifications.
- Identify the files that will be affected.
- Report potential risks to existing functionality.

After completing a task, report:
- What was implemented.
- Which files were modified.
- Which existing functionality was preserved.
- Any remaining issues or incomplete work.

## 8. PRIORITY RULES

When instructions conflict, follow this priority:

1. User's explicit instructions.
2. Existing application functionality and database integrity.
3. `design.md` and Stitch design references.
4. Existing project architecture and coding conventions.
5. Reasonable implementation decisions where references are incomplete.

FINAL RULE:

Treat TemuBalik as an existing application that must be improved carefully, not a new application that should be rebuilt from scratch.

Always prioritize design accuracy, functionality, database integrity, and maintainability.