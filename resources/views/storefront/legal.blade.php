@extends('layouts.storefront')

@php
    $locale = app()->getLocale();
    $isRtl = $locale === 'ar';
    $settings = \App\Models\StoreSetting::allAsMap();
    $whatsapp = preg_replace('/[^0-9]/', '', $settings['whatsapp_number'] ?? '212600000000');
    $brandName = $settings['brand_name'] ?? 'ADRIN';
    $instagramUrl = $settings['instagram_url'] ?? 'https://instagram.com/adrin.maison';
    $contactEmail = $settings['contact_email'] ?? 'contact@adrin.store';

    $pages = [
        'privacy' => [
            'route' => route('legal.privacy'),
            'kicker_fr' => 'PROTECTION DES DONNÉES · LOI 09-08',
            'kicker_ar' => 'حماية المعطيات الشخصية · القانون 09-08',
            'nav_fr' => 'Politique de confidentialité',
            'nav_ar' => 'سياسة الخصوصية',
            'title_fr' => 'Politique de Confidentialité',
            'title_ar' => 'سياسة الخصوصية وحماية البيانات',
            'lead_fr' => "Chez {$brandName}, la confidentialité de vos coordonnées est traitée avec la même exigence que la confection de nos pièces. Aucune carte bancaire n'est requise sur notre boutique.",
            'lead_ar' => "في دار {$brandName}، نحمي خصوصية بياناتك الشخصية بنفس الدقة التي نعتني بها بصناعة حقائبنا. لا نطلب أي بطاقة بنكية على المتجر.",
            'sections' => [
                [
                    'title_fr' => '1. Données collectées lors de votre commande',
                    'title_ar' => '1. البيانات التي نجمعها عند إتمام الطلب',
                    'body_fr' => [
                        'Lorsque vous passez une commande en paiement à la livraison (COD) sur adrin.store, nous collectons uniquement les informations indispensables à la préparation et à l’acheminement de votre colis : nom complet, numéro de téléphone marocain, ville, adresse de livraison et éventuelle remarque pour le livreur.',
                        'Nous ne collectons ni ne stockons aucune donnée de carte bancaire sur notre site.',
                    ],
                    'body_ar' => [
                        'عند تسجيل طلبية بخدمة الدفع عند الاستلام (COD) على موقع adrin.store، نجمع فقط المعلومات الضرورية لتجهيز وتوصيل طلبك: الاسم الكامل، رقم الهاتف المغربي، المدينة، عنوان التوصيل وأي ملاحظة اختيارية للموزع.',
                        'نحن لا نطلب ولا نخزّن أي معلومات متعلقة بالبطاقات البنكية نهائياً.',
                    ],
                ],
                [
                    'title_fr' => '2. Utilisation de vos informations & WhatsApp',
                    'title_ar' => '2. كيفية استخدام بياناتك والتواصل عبر واتساب',
                    'body_fr' => [
                        'Vos coordonnées servent exclusivement à : confirmer votre commande par appel ou via notre messagerie officielle WhatsApp Cloud API, organiser la livraison avec notre partenaire transporteur, assurer le suivi après-vente et prévenir les commandes frauduleuses.',
                        'Vos données ne sont jamais vendues ni louées à des tiers.',
                    ],
                    'body_ar' => [
                        'تُستخدم بياناتك حصرياً من أجل: تأكيد طلبيتك عبر الاتصال أو عبر حسابنا الرسمي في واتساب (WhatsApp Cloud API)، تنسيق التوصيل مع شركة الشحن، متابعة خدمة ما بعد البيع، وحماية المتجر من الطلبيات الوهمية.',
                        'لا نبيع ولا نؤجر بياناتك لأي جهة خارجية تحت أي ظرف.',
                    ],
                ],
                [
                    'title_fr' => '3. Cookies, mesure d’audience & Meta Pixel / CAPI',
                    'title_ar' => '3. ملفات الارتباط (Cookies) و Meta Pixel / CAPI',
                    'body_fr' => [
                        'Le site utilise des cookies techniques (panier, choix de langue FR/AR, suivi de session) ainsi que des outils de mesure publicitaire (Meta Pixel et Meta Conversions API) afin de mesurer l’efficacité de nos campagnes et améliorer votre expérience.',
                        'Les signaux de correspondance avancée transmis au serveur Meta (téléphone, nom, ville) sont systématiquement chiffrés en SHA-256 avant transmission.',
                    ],
                    'body_ar' => [
                        'يستخدم الموقع ملفات تعريف ارتباط تقنية (حفظ سلة التسوق، اختيار اللغة العربية/الفرنسية) وأدوات قياس الأداء الإعلاني (Meta Pixel و Meta Conversions API) لتحسين تجربتك وجودة عروضنا.',
                        'جميع إشارات المطابقة المتقدمة المرسلة عبر السيرفر (الهاتف، الاسم، المدينة) يتم تشفيرها تلقائياً بخوارزمية SHA-256 قبل الإرسال.',
                    ],
                ],
                [
                    'title_fr' => '4. Conservation & vos droits (Loi marocaine 09-08)',
                    'title_ar' => '4. مدة الاحتفاظ بالبيانات وحقوقك (القانون المغربي 09-08)',
                    'body_fr' => [
                        'Conformément à la loi marocaine n° 09-08 relative à la protection des personnes physiques à l’égard du traitement des données à caractère personnel, vous disposez d’un droit d’accès, de rectification et de suppression de vos données personnelles.',
                        "Pour exercer ce droit ou demander la suppression de vos coordonnées, contactez notre conciergerie directement par WhatsApp (+{$whatsapp}) ou par email à {$contactEmail}. Traitement sous 48h ouvrées.",
                    ],
                    'body_ar' => [
                        'طبقاً للقانون المغربي رقم 09-08 المتعلق بحماية الأشخاص الذاتيين تجاه معالجة المعطيات ذات الطابع الشخصي، يحق لك في أي وقت طلب الاطلاع على بياناتك أو تعديلها أو حذفها نهائياً.',
                        "لممارسة هذا الحق أو طلب حذف بياناتك، يكفي التواصل مع خدمة الزبناء عبر واتساب (+{$whatsapp}) أو عبر البريد الإلكتروني {$contactEmail}، وسيتم التنفيذ خلال 48 ساعة عمل.",
                    ],
                ],
            ],
        ],
        'shipping' => [
            'route' => route('legal.shipping'),
            'kicker_fr' => 'EXPÉDITION MAROC · ÉCHANGE 7 JOURS',
            'kicker_ar' => 'التوصيل بالمغرب · استبدال خلال 7 أيام',
            'nav_fr' => 'Livraison & Retours',
            'nav_ar' => 'التوصيل والاستبدال',
            'title_fr' => 'Politique de Livraison & Retours',
            'title_ar' => 'سياسة التوصيل والاستبدال والإرجاع',
            'lead_fr' => 'Livraison rapide partout au Maroc, inspection de votre sac avant paiement à la réception et échange simplifié sous 7 jours.',
            'lead_ar' => 'توصيل سريع إلى جميع مدن المغرب، إمكانية معاينة الحقيبة قبل الدفع عند الاستلام، واستبدال مرن خلال 7 أيام.',
            'sections' => [
                [
                    'title_fr' => '1. Délais et zones de livraison au Maroc',
                    'title_ar' => '1. آجال ومناطق التوصيل داخل المغرب',
                    'body_fr' => [
                        'Casablanca, Rabat, Mohammedia, Marrakech, Tanger, Fès, Agadir et grandes villes : livraison estimée entre 24h et 48h ouvrées après confirmation de la commande.',
                        'Autres villes et localités du Royaume : livraison estimée entre 48h et 72h ouvrées.',
                        'Les frais de livraison exacts (ou la mention « GRATUIT · 0 MAD » lorsque la livraison est offerte) sont affichés clairement dans le récapitulatif avant validation.',
                    ],
                    'body_ar' => [
                        'الدار البيضاء، الرباط، المحمدية، مراكش، طنجة، فاس، أكادير والمدن الكبرى: توصيل سريع خلال 24 إلى 48 ساعة عمل بعد تأكيد الطلب.',
                        'باقي مدن ومناطق المملكة: توصيل خلال 48 إلى 72 ساعة عمل.',
                        'تظهر تكلفة التوصيل بدقة (أو عبارة « مجاني · 0 MAD » عند توفر التوصيل المجاني) بوضوح في ملخص الطلب قبل التأكيد.',
                    ],
                ],
                [
                    'title_fr' => '2. Paiement à la livraison (COD) & vérification',
                    'title_ar' => '2. الدفع عند الاستلام وفحص الطلبية',
                    'body_fr' => [
                        'Le règlement s’effectue exclusivement en espèces (Dirhams Marocains — MAD) directement auprès du livreur lors de la remise du colis.',
                        'Vous avez la possibilité de vérifier la conformité de votre pièce (modèle, teinte, finitions) au moment de la livraison avant tout règlement.',
                    ],
                    'body_ar' => [
                        'يتم الدفع نقداً بالدرهم المغربي (MAD) مباشرة للموزع عند استلام الطلبية عند باب منزلك أو مقر عملك.',
                        'يحق لك معاينة الحقيبة والتأكد من مطابقة الموديل واللون والجودة لحظة الاستلام قبل الدفع.',
                    ],
                ],
                [
                    'title_fr' => '3. Échanges et retours sous 7 jours',
                    'title_ar' => '3. شروط الاستبدال والإرجاع خلال 7 أيام',
                    'body_fr' => [
                        'Vous disposez d’un délai de 7 jours calendaires à compter de la réception pour demander un échange de teinte, de modèle ou un retour.',
                        'La pièce doit être retournée à l’état neuf, non portée, accompagnée de sa housse de protection et de son emballage d’origine ADRIN.',
                        'En cas d’erreur de préparation ou de défaut de fabrication constaté à la réception, ADRIN prend intégralement en charge les frais de retour et de réexpédition.',
                    ],
                    'body_ar' => [
                        'تتوفرين على مهلة 7 أيام كاملة من تاريخ الاستلام لطلب استبدال اللون أو الموديل أو إرجاع المنتج.',
                        'يشترط أن تكون الحقيبة في حالتها الأصلية الجديدة، غير مستعملة، ومرفقة بغطاء الحماية وعلبة التغليف الأصلية لـ ADRIN.',
                        'في حالة وجود أي خطأ في الطلبية أو عيب مصنعي عند الاستلام، تتحمل ADRIN كامل مصاريف الإرجاع وإعادة الشحن مجاناً.',
                    ],
                ],
                [
                    'title_fr' => '4. Comment initier un échange ?',
                    'title_ar' => '4. كيف تطلبين الاستبدال أو الإرجاع؟',
                    'body_fr' => [
                        "Envoyez simplement votre numéro de référence (ex : ADR-XXXXXX) sur notre WhatsApp Conciergerie (+{$whatsapp}). Notre équipe organise le passage du livreur et l'envoi de votre nouvelle pièce en priorité.",
                    ],
                    'body_ar' => [
                        "يكفي إرسال رقم طلبيتك (مثال: ADR-XXXXXX) عبر واتساب خدمة الزبناء (+{$whatsapp})، وسيقوم فريقنا بترتيب عملية الاستبدال مع الموزع بكل سلاسة وسرعة.",
                    ],
                ],
            ],
        ],
        'terms' => [
            'route' => route('legal.terms'),
            'kicker_fr' => 'CONDITIONS CONTRACTUELLES · MAD',
            'kicker_ar' => 'الشروط التعاقدية · الدرهم المغربي',
            'nav_fr' => 'Conditions générales (CGV)',
            'nav_ar' => 'الشروط والأحكام',
            'title_fr' => 'Conditions Générales de Vente',
            'title_ar' => 'الشروط والأحكام العامة للبيع',
            'lead_fr' => "Les présentes conditions régissent l'ensemble des ventes de pièces de maroquinerie réalisées sur la boutique officielle {$brandName} (adrin.store).",
            'lead_ar' => "تنظم هذه الشروط جميع عمليات الشراء والبيع التي تتم عبر المتجر الرسمي لدار {$brandName} (adrin.store).",
            'sections' => [
                [
                    'title_fr' => '1. Produits, tarifs & offres spéciales',
                    'title_ar' => '1. المنتجات والأسعار والعروض الخاصة',
                    'body_fr' => [
                        'Tous les prix affichés sur adrin.store sont indiqués en Dirhams Marocains (MAD), toutes taxes comprises.',
                        'Les offres promotionnelles (telles que les offres Duo ou codes privilèges) s’appliquent automatiquement dans les conditions indiquées sur la fiche produit concernée.',
                        'Les photographies des pièces sont réalisées avec le plus grand soin ; de légères nuances de teinte peuvent exister selon le calibrage de votre écran.',
                    ],
                    'body_ar' => [
                        'جميع الأسعار المعروضة على موقع adrin.store هي بالدرهم المغربي (MAD) وشاملة لجميع الرسوم.',
                        'العروض الترويجية (مثل عروض القطعتين Duo أو أكواد التخفيض) تُطبق تلقائياً وفق الشروط الموضحة في صفحة كل منتج.',
                        'نحرص على تصوير الحقائب بأعلى دقة ممكنة؛ وقد يظهر اختلاف طفيف جداً في درجة اللون حسب إعدادات شاشة الهاتف.',
                    ],
                ],
                [
                    'title_fr' => '2. Confirmation de commande & précommandes',
                    'title_ar' => '2. تأكيد الطلبيات والطلب المسبق',
                    'body_fr' => [
                        'Chaque commande passée sur le site fait l’objet d’une confirmation téléphonique ou via WhatsApp avant expédition. En l’absence de confirmation après plusieurs tentatives, ADRIN se réserve le droit d’annuler la commande afin de libérer le stock.',
                        'Pour les pièces signalées en « Précommande Atelier », le délai indicatif de confection est communiqué dès la confirmation.',
                        'ADRIN se réserve le droit de refuser toute commande présentant des coordonnées manifestement erronées ou un historique répété de colis refusés sans motif légitime.',
                    ],
                    'body_ar' => [
                        'تخضع كل طلبية مسجلة في الموقع للتأكيد الهاتفي أو عبر واتساب قبل الشحن. في حال تعذر التواصل بعد عدة محاولات، تحتفظ ADRIN بحق إلغاء الطلبية لتحرير المخزون.',
                        'بالنسبة للقطع الموضّحة كـ « طلب مسبق من المشغل »، يتم إبلاغ الزبونة بمدة التجهيز الدقيقة عند التأكيد.',
                        'تحتفظ ADRIN بحق رفض أو إلغاء أي طلبية تحمل معلومات غير صحيحة أو سجل متكرر من رفض استلام الطرود دون سبب مشروع.',
                    ],
                ],
                [
                    'title_fr' => '3. Propriété intellectuelle',
                    'title_ar' => '3. حقوق الملكية الفكرية',
                    'body_fr' => [
                        'L’ensemble des modèles, photographies, visuels, textes, logos et éléments graphiques présents sur adrin.store sont la propriété exclusive de Maison ADRIN. Toute reproduction totale ou partielle sans autorisation écrite est strictement interdite.',
                    ],
                    'body_ar' => [
                        'جميع التصاميم والصور والنصوص والشعارات والعناصر البصرية المنشورة على adrin.store هي ملكية حصرية لدار ADRIN، ويُمنع نسخها أو إعادة استخدامها دون إذن كتابي مسبق.',
                    ],
                ],
                [
                    'title_fr' => '4. Droit applicable & médiation',
                    'title_ar' => '4. القانون المعمول به وخدمة الزبناء',
                    'body_fr' => [
                        'Les présentes CGV sont soumises au droit marocain. En cas de différend, nous privilégions systématiquement une résolution amiable et rapide via notre conciergerie WhatsApp.',
                    ],
                    'body_ar' => [
                        'تخضع هذه الشروط للقوانين الجاري بها العمل في المملكة المغربية. وفي حال أي استفسار أو ملاحظة، نلتزم دائماً بالحل الودي والسريع عبر خدمة الزبناء.',
                    ],
                ],
            ],
        ],
        'imprint' => [
            'route' => route('legal.imprint'),
            'kicker_fr' => 'MAISON ADRIN · MAROC',
            'kicker_ar' => 'دار ADRIN · المغرب',
            'nav_fr' => 'Mentions légales',
            'nav_ar' => 'البيانات القانونية',
            'title_fr' => 'Mentions Légales & Contact',
            'title_ar' => 'البيانات القانونية والتواصل الرسمي',
            'lead_fr' => "Informations légales relatives à l'éditeur de la boutique officielle {$brandName} (adrin.store).",
            'lead_ar' => "المعلومات القانونية والرسمية الخاصة بإدارة المتجر الإلكتروني {$brandName} (adrin.store).",
            'sections' => [
                [
                    'title_fr' => '1. Éditeur du site',
                    'title_ar' => '1. الجهة المشغلة للموقع',
                    'body_fr' => [
                        "Marque & Maison : {$brandName} — Maroquinerie contemporaine, Designed & Crafted in Morocco.",
                        'Domaine officiel : https://adrin.store',
                        "Contact Conciergerie WhatsApp : +{$whatsapp}",
                        "Email de contact : {$contactEmail}",
                    ],
                    'body_ar' => [
                        "العلامة التجارية: {$brandName} — دار مغربية للحقائب المعاصرة، مصممة ومصنوعة في المغرب.",
                        'الموقع الرسمي: https://adrin.store',
                        "واتساب خدمة الزبناء: +{$whatsapp}",
                        "البريد الإلكتروني الرسمي: {$contactEmail}",
                    ],
                ],
                [
                    'title_fr' => '2. Hébergement & sécurité',
                    'title_ar' => '2. الاستضافة والأمان',
                    'body_fr' => [
                        'Le site adrin.store est hébergé sur une infrastructure cloud sécurisée (Hostinger International Ltd.) protégée par chiffrement SSL/TLS HTTPS permanent.',
                    ],
                    'body_ar' => [
                        'موقع adrin.store مستضاف على خوادم سحابية مؤمّنة بالكامل (Hostinger International Ltd.) ومحمية بشهادة تشفير SSL/TLS HTTPS على جميع الصفحات.',
                    ],
                ],
                [
                    'title_fr' => '3. Service Client & horaires',
                    'title_ar' => '3. أوقات عمل خدمة الزبناء',
                    'body_fr' => [
                        'Notre équipe est disponible 7j/7 de 9h00 à 21h00 sur WhatsApp et Instagram pour vous conseiller sur nos modèles, suivre une livraison ou organiser un échange.',
                    ],
                    'body_ar' => [
                        'فريق خدمة الزبناء متاح طوال أيام الأسبوع من 09:00 صباحاً إلى 21:00 مساءً عبر واتساب وإنستغرام لمساعدتك في اختيار الحقيبة، تتبع طلبيتك أو تنسيق الاستبدال.',
                    ],
                ],
            ],
        ],
    ];

    $doc = $pages[$pageKey] ?? $pages['privacy'];
    $pageTitle = ($isRtl ? $doc['title_ar'] : $doc['title_fr']) . ' — ' . $brandName;
    $metaDesc = $isRtl ? $doc['lead_ar'] : $doc['lead_fr'];
@endphp

@section('title', $pageTitle)
@section('meta_description', $metaDesc)

@push('styles')
<style>
.alegal-hero {
    background: #0A0A0A;
    color: #FFFFFF;
    padding: clamp(3.2rem, 6vw, 5.2rem) 0 clamp(2.4rem, 4.5vw, 3.6rem);
    border-bottom: 1px solid rgba(255, 255, 255, 0.08);
}
.alegal-kicker {
    display: inline-flex;
    align-items: center;
    gap: 0.55rem;
    font-family: 'Outfit', 'IBM Plex Sans Arabic', sans-serif;
    font-size: 0.7rem;
    font-weight: 700;
    letter-spacing: 0.2em;
    text-transform: uppercase;
    color: #D4856B;
    margin-bottom: 0.9rem;
}
.alegal-kicker::before {
    content: '';
    width: 18px;
    height: 1.5px;
    background: #B85032;
}
.alegal-title {
    font-family: 'Outfit', 'IBM Plex Sans Arabic', sans-serif;
    font-size: clamp(2rem, 4.2vw, 3.2rem);
    font-weight: 700;
    letter-spacing: -0.025em;
    line-height: 1.1;
    margin: 0 0 1rem;
    color: #FFFFFF;
}
.alegal-lead {
    max-width: 680px;
    font-size: clamp(0.95rem, 1.3vw, 1.06rem);
    line-height: 1.7;
    color: rgba(255, 255, 255, 0.72);
    margin: 0;
}
.alegal-updated {
    margin-top: 1.4rem;
    font-size: 0.76rem;
    letter-spacing: 0.06em;
    color: rgba(255, 255, 255, 0.45);
}
.alegal-body {
    background: #FAF9F6;
    padding: clamp(2.4rem, 5vw, 4.5rem) 0 clamp(4rem, 7vw, 6rem);
}
.alegal-grid {
    display: grid;
    grid-template-columns: 260px minmax(0, 1fr);
    gap: clamp(1.8rem, 4vw, 4rem);
    align-items: start;
}
.alegal-nav {
    position: sticky;
    top: 94px;
    background: #FFFFFF;
    border: 1px solid rgba(10, 10, 10, 0.08);
    padding: 0.65rem;
    display: flex;
    flex-direction: column;
    gap: 0.25rem;
}
.alegal-nav-label {
    font-family: 'Outfit', 'IBM Plex Sans Arabic', sans-serif;
    font-size: 0.68rem;
    font-weight: 700;
    letter-spacing: 0.16em;
    text-transform: uppercase;
    color: #777;
    padding: 0.55rem 0.85rem 0.4rem;
}
.alegal-nav a {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0.78rem 0.9rem;
    font-size: 0.88rem;
    font-weight: 600;
    color: #2B2B2B;
    text-decoration: none;
    transition: background 0.18s ease, color 0.18s ease;
}
.alegal-nav a:hover {
    background: #F3F1ED;
    color: #0A0A0A;
}
.alegal-nav a.is-active {
    background: #0A0A0A;
    color: #FFFFFF;
}
.alegal-card {
    background: #FFFFFF;
    border: 1px solid rgba(10, 10, 10, 0.08);
    padding: clamp(1.6rem, 3.8vw, 3rem);
    text-align: start;
}
.alegal-section {
    width: 100%;
    text-align: start;
}
.alegal-section + .alegal-section {
    margin-top: 2.2rem;
    padding-top: 2.2rem;
    border-top: 1px solid rgba(10, 10, 10, 0.08);
}
.alegal-section h2 {
    font-family: 'Outfit', 'IBM Plex Sans Arabic', sans-serif;
    font-size: clamp(1.12rem, 1.8vw, 1.34rem);
    font-weight: 700;
    color: #0A0A0A;
    margin: 0 0 0.85rem;
    letter-spacing: -0.01em;
}
.alegal-section p {
    font-size: 0.96rem;
    line-height: 1.82;
    color: #3A3835;
    margin: 0 0 0.8rem;
    max-width: none;
}
.alegal-section p:last-child {
    margin-bottom: 0;
}
.alegal-contact-strip {
    margin-top: 2.6rem;
    padding: 1.5rem 1.75rem;
    background: #F3F1ED;
    border-inline-start: 3px solid #B85032;
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 1.1rem;
}
.alegal-contact-strip h3 {
    font-family: 'Outfit', 'IBM Plex Sans Arabic', sans-serif;
    font-size: 1rem;
    font-weight: 700;
    color: #0A0A0A;
    margin: 0 0 0.25rem;
}
.alegal-contact-strip p {
    font-size: 0.86rem;
    color: #555;
    margin: 0;
}
.alegal-contact-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 0.65rem;
}
.alegal-btn {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.72rem 1.25rem;
    font-family: 'Outfit', 'IBM Plex Sans Arabic', sans-serif;
    font-size: 0.78rem;
    font-weight: 700;
    letter-spacing: 0.09em;
    text-transform: uppercase;
    text-decoration: none;
    transition: opacity 0.18s ease, transform 0.18s ease;
}
.alegal-btn-dark {
    background: #0A0A0A;
    color: #FFFFFF;
}
.alegal-btn-outline {
    background: #FFFFFF;
    color: #0A0A0A;
    border: 1px solid rgba(10, 10, 10, 0.2);
}
.alegal-btn:hover {
    opacity: 0.9;
}
@media (max-width: 900px) {
    .alegal-grid {
        grid-template-columns: 1fr;
    }
    .alegal-nav {
        position: static;
        flex-direction: row;
        flex-wrap: nowrap;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
        padding: 0.45rem;
    }
    .alegal-nav-label {
        display: none;
    }
    .alegal-nav a {
        white-space: nowrap;
        font-size: 0.8rem;
        padding: 0.6rem 0.9rem;
    }
}
</style>
@endpush

@section('content')
<section class="alegal-hero">
    <div class="container">
        <span class="alegal-kicker">{{ $isRtl ? $doc['kicker_ar'] : $doc['kicker_fr'] }}</span>
        <h1 class="alegal-title">{{ $isRtl ? $doc['title_ar'] : $doc['title_fr'] }}</h1>
        <p class="alegal-lead">{{ $isRtl ? $doc['lead_ar'] : $doc['lead_fr'] }}</p>
        <p class="alegal-updated">
            {{ $isRtl ? 'آخر تحديث : ' : 'Dernière mise à jour : ' }}{{ date('Y') }} · {{ $brandName }} Maroc
        </p>
    </div>
</section>

<section class="alegal-body">
    <div class="container">
        <div class="alegal-grid">
            <aside class="alegal-nav" aria-label="{{ $isRtl ? 'الصفحات القانونية' : 'Pages légales' }}">
                <span class="alegal-nav-label">{{ $isRtl ? 'السياسات والقانون' : 'Documents officiels' }}</span>
                @foreach($pages as $key => $item)
                    <a href="{{ $item['route'] }}" class="{{ $key === $pageKey ? 'is-active' : '' }}">
                        <span>{{ $isRtl ? $item['nav_ar'] : $item['nav_fr'] }}</span>
                        <span aria-hidden="true">{{ $isRtl ? '←' : '→' }}</span>
                    </a>
                @endforeach
            </aside>

            <article class="alegal-card">
                @foreach($doc['sections'] as $section)
                    <div class="alegal-section">
                        <h2>{{ $isRtl ? $section['title_ar'] : $section['title_fr'] }}</h2>
                        @foreach(($isRtl ? $section['body_ar'] : $section['body_fr']) as $paragraph)
                            <p>{{ $paragraph }}</p>
                        @endforeach
                    </div>
                @endforeach

                <div class="alegal-contact-strip">
                    <div>
                        <h3>{{ $isRtl ? 'هل لديكِ استفسار حول طلبكِ أو بياناتكِ؟' : 'Une question sur votre commande ou vos données ?' }}</h3>
                        <p>{{ $isRtl ? 'فريق خدمة الزبناء يجيبكِ يومياً عبر واتساب من 09:00 إلى 21:00.' : 'Notre conciergerie vous répond 7j/7 sur WhatsApp de 9h à 21h.' }}</p>
                    </div>
                    <div class="alegal-contact-actions">
                        <a href="https://wa.me/{{ $whatsapp }}" target="_blank" rel="noopener" class="alegal-btn alegal-btn-dark">
                            WhatsApp Conciergerie
                        </a>
                        <a href="{{ route('tracking') }}" class="alegal-btn alegal-btn-outline">
                            {{ $isRtl ? 'تتبع طلبيتي' : 'Suivre ma commande' }}
                        </a>
                    </div>
                </div>
            </article>
        </div>
    </div>
</section>
@endsection
