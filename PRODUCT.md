# Product

<!-- impeccable:product-schema 1 -->

## Platform

web

## Users

A broad Arabic-speaking public audience interested in self-development: students, working professionals, parents and aspiring trainers across the Gulf and the wider Arab world. They browse the public site to choose a course, then return as enrolled learners to study, often on a phone. Two internal audiences use the same product: instructors who deliver content, and admins/supervisors who run the institute day to day.

## Product Purpose

The official online home of Jad International Institute (المعهد الدولي جاد) and the training programs of Dr. Ahmed Gad Abu El-Wafa (الدكتور أحمد جاد أبو الوفا). It sells and delivers recorded courses, live courses and full multi-level programs, and issues certificates when learners meet the completion rules. Success means a visitor can find the right course, pay for it, learn through to the end, and receive a certificate.

## Positioning

Open decision: the user has not yet chosen what sets the institute apart (candidates discussed: the founder's personal authority, publicly verifiable certificates, the mix of live and recorded learning in one place). Future work must not assert a differentiator until one is confirmed.

## Operating Context

- Public site: home, about, founder page, course catalog (search/filter/sort), course detail, packages, events with registration, blog, learning library, testimonials, certificate verification, FAQ, contact.
- Learner account: dashboard, my courses with progress, learning room with resume-where-you-left-off, favorites, notes, files, live-lecture schedule and recordings, notifications, quizzes, certificates, orders/receipts/instalments, support tickets, affiliate program, profile.
- Admin panel: courses and curriculum, learners, instructors and supervisors, enrolments, orders and payments, packages and subscriptions, coupons, affiliates, certificates, events, articles and library, testimonials, FAQ, campaigns and notifications (in-app/email/WhatsApp), support, reports with CSV export, settings, backups, activity log, editable roles and permissions, and a feature on/off panel.
- Payments: online gateway (sandbox + Stripe, extensible), bank transfer with receipt upload and review, manual enrolment, instalments with reminders, numbered receipts, coupons, bundles, time-based subscriptions.

## Capabilities and Constraints

- Laravel 13 / PHP 8.3+, Blade templates with plain CSS/JS and no front-end build step, so it can run on ordinary PHP hosting (e.g. Hostinger). Styles live in `public/css/app.css`.
- Arabic first and right-to-left; English and French prepared through `lang/*.json` and `APP_ENABLED_LOCALES`.
- Every feature can be switched off from the admin panel (`config/features.php`); hidden features must disappear cleanly from navigation and pages.
- Course structure: levels → units → lessons + quizzes. Video from YouTube/Vimeo/Bunny/mp4/HLS; live links appear 15 minutes before a session; drip content, free previews, access expiry.
- Certificates: automatic or manual issue, grade from the final quiz, public verification code, revocation, printable/PDF page.
- A static preview of public pages is exported to GitHub Pages (`php artisan site:export`); login, payment, learning and admin need a PHP server.
- The README states this phase focused on functionality and that the final visual design is still to come.

## Brand Commitments

- Name: المعهد الدولي جاد / Jad International Institute, logo at `public/images/logo.png`.
- Arabic tagline in settings: "منهج · تدريب · تطوير". English motto in the layout: "KNOWLEDGE · PRACTICE · IMPACT".
- The founder, Dr. Ahmed Gad Abu El-Wafa, is presented as trainer and consultant (مدرب ومستشار) and has a dedicated page.

## Evidence on Hand

- Demo content only (`database/seeders/DemoSeeder.php`): soft-skills, leadership and trainer-certification courses, a bundle, an annual subscription, an event, blog posts, a library PDF and testimonials. Per the user, these subjects and the Gulf/Arab-world market are roughly right, but the specific items are placeholders.
- No real testimonials, learner numbers, accreditations, partner logos or press exist in the repository. Future work must not fabricate any of them.

## Product Principles

1. Arabic-first: right-to-left reading, Arabic copy and Arab-world payment habits (bank transfer, instalments) are the default case, not an adaptation.
2. A learner should always know where they are in a course and how to continue.
3. Trust is earned with verifiable facts (certificate codes, clear prices, receipts), never invented proof.
4. Must stay runnable on plain PHP hosting with no build step.
5. Any feature may be switched off, so every page has to hold up with sections missing.
