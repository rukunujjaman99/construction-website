MONOFORM CMS (PHP OOP + MySQL)

LAGBE: PHP 8.1+ (pdo_mysql, mbstring, fileinfo, gd, dom), MySQL 5.7+ / MariaDB 10.4+, Apache (mod_rewrite).

XAMPP-e chalano
  1. Zip extract kore "monoform-cms" folder ta C:\xampp\htdocs\ e rakhun.
  2. XAMPP Control Panel theke Apache ar MySQL start korun.
  3. Browser-e: http://localhost/monoform-cms/
  4. Installer asbe. Host: localhost, Database: monoform, Username: root, Password: (XAMPP default khali).
     Nijer admin email ar password (kompokkhe 10 character) din.
  5. Install hole admin login: http://localhost/monoform-cms/admin

cPanel / live hosting
  1. MySQL Database ar user banan, user-ke ALL PRIVILEGES din.
  2. public_html e file upload korun (.htaccess shoho - hidden file dekhano on rakhun).
  3. Domain open kore installer-e database-er tottho din. Website URL-e https:// din.
  4. Install sheshe install.php delete korun.
  uploads/ folder ar website folder writable thakte hobe.

PORE DOMAIN BADLALE: config.php er 'app_url' thik korun (sitemap, canonical URL er jonno).
BACKUP: phpMyAdmin theke database export + uploads/ folder + config.php.

ADMIN PANEL
  Dashboard    - notun enquiry, quick add, 14 diner chart, SEO health, to-do
  Enquiries    - website form-er message; WhatsApp reply, done/spam, CSV
  Pages        - page ar section add, drag kore sajano, hide
  Client reviews - asol client er review; home page er slider e dekhay
  Website texts  - button, form label, choto lekha gulo bodlano
  Services, Blog posts, Categories, Media
  Header & menu - logo, button, header menu (drag, dropdown)
  Footer & menu - footer menu, about text, social link, copyright
  SEO manager  - sob page/service/post-er meta title/description eksathe,
                 Google preview, Analytics, sitemap,
                 Header / Body / Footer code (shudhu Super Admin ba "code" permission)
  Settings     - company, contact, Email (SMTP), shared text
  Users, Roles

ENQUIRY EMAIL (Gmail)
  Message always admin panel-e save hoy. Email-eo pete:
  Settings > Email > Server: smtp.gmail.com, Port: 587, TLS,
  Username: apnar Gmail, Password: Google "App Password" (normal password noy),
  Save kore "Send test email" chapun.
  XAMPP-e SMTP chara email jay na.

PURONO VERSION THEKE UPDATE
  1. Database ar folder-er backup nin.
  2. config.php ar uploads/ folder rekhe baki sob file notun file diye replace korun.
  3. install.php dorkar nei, muche din. Database nije nije update hoy
     (prothom bar site khulle).

LAUNCH-ER AGE
  * Footer & menu: social link-e "#" er jaygay asol Facebook/YouTube/LinkedIn/Instagram link din.
  * Pages > Home > Video slider: YouTube link paste korun (watch, youtu.be ba shorts).
  * Client reviews: asol review add korle tobei visitor der kache section dekhabe.
  * Pages > Home > Awards & recognitions: asol award/certificate add korle tobei
    visitor der kache section dekhabe.
  * Pages > Home > Coverage area: heading, lekha ar area list.
  * Photo gulo illustrative; nijer project-er photo din.
  * Price gulo "On quotation" - chaile Services theke asol price din.

Local test chara Apache: php -S localhost:8000 index.php
Font, Bootstrap ar icon CDN theke load hoy (internet lagbe).
