# HireHub

Job portal: companies post vacancies, candidates apply with a CV, companies email chosen candidates.

| Topic | Where in the project |
|---|---|
| HTML / CSS | all pages, theme.css |
| jQuery, toggleClass | jobs.html (tab switching with toggleClass), contact.html |
| AJAX | contact.html and jobs.html ($.ajax to PHP), Cloudinary upload (fetch) |
| GET / POST | GET api/ping.php, api/inbox.php; POST api/contact.php, api/send_interview.php |
| JSON | request and response bodies of all api/*.php, Firestore documents |
| Form submission | contact form (api/contact.php), login, application form |
| PHP | api/*.php (run on XAMPP) |
| JWT | Firebase ID token, verified with RS256 in api/lib.php (verify_firebase_jwt) |
| SMTP | PHPMailer, smtp.gmail.com:587 STARTTLS (api/lib.php) |
| MIME | multipart/alternative emails: HTML + plain text, UTF-8, base64 |
| POP3 | api/inbox.php reads the mailbox over pop.gmail.com:995 SSL |
| DNS | MX/A record check of the sender's email domain (api/contact.php) |
| MITM protection | HTTPS, HSTS header (_headers), TLS certificate checks for SMTP, POP3 and JWT key download |
| CI/CD | .github/workflows/ci-cd.yml (test, then deploy to Netlify) |

Setup: copy api/config.php with your own Gmail App Password (never commit it).