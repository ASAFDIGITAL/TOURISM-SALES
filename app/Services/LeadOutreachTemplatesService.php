<?php

namespace App\Services;

use App\Models\Lead;

class LeadOutreachTemplatesService
{
    public const TEMPLATE_NEW_SYSTEM = 'new_system_launch';
    public const TEMPLATE_FREE_TRIAL = 'free_trial_14d';
    public const TEMPLATE_FREE_DEMO = 'free_demo_offer';
    public const TEMPLATE_WHATSAPP_HOOK = 'whatsapp_automation_hook';
    public const TEMPLATE_FOLLOWUP = 'gentle_followup';

    /**
     * @return array<string, string>
     */
    public function getTemplateOptions(?string $locale = null): array
    {
        $lang = in_array($locale, ['he', 'ar', 'en'], true) ? $locale : app()->getLocale();

        return match ($lang) {
            'ar' => [
                self::TEMPLATE_NEW_SYSTEM => '🚀 نظام جديد لإدارة وكالات السياحة (التعريف)',
                self::TEMPLATE_FREE_TRIAL => '🎁 دعوة لتجربة مجانية 14 يوماً بدون بطاقة',
                self::TEMPLATE_FREE_DEMO => '🎯 عرض توضيحي مجاني (10 دقائق)',
                self::TEMPLATE_WHATSAPP_HOOK => '💬 عروض الأسعار، التذكيرات التلقائية وواتساب',
                self::TEMPLATE_FOLLOWUP => '👋 متابعة لطيفة لليد لم يرد بعد',
            ],
            'en' => [
                self::TEMPLATE_NEW_SYSTEM => '🚀 New Travel Agency CRM Launch Intro',
                self::TEMPLATE_FREE_TRIAL => '🎁 14-Day Free Trial (No Credit Card)',
                self::TEMPLATE_FREE_DEMO => '🎯 Quick 10-Min Free Live Demo Offer',
                self::TEMPLATE_WHATSAPP_HOOK => '💬 WhatsApp Automation, Quotes & Branded PDFs',
                self::TEMPLATE_FOLLOWUP => '👋 Friendly Follow-Up Reminder',
            ],
            default => [
                self::TEMPLATE_NEW_SYSTEM => '🚀 פתיחת מערכת חדשה לניהול סוכנות תיירות',
                self::TEMPLATE_FREE_TRIAL => '🎁 14 ימי ניסיון בחינם (ללא כרטיס אשראי)',
                self::TEMPLATE_FREE_DEMO => '🎯 הצעה להדגמה קצרה של 10 דקות בחינם',
                self::TEMPLATE_WHATSAPP_HOOK => '💬 אוטומציית וואטסאפ, הצעות מחיר וקבלות PDF',
                self::TEMPLATE_FOLLOWUP => '👋 תזכורת / פולואפ קצר וחם',
            ],
        };
    }

    public function render(string $templateKey, ?Lead $lead = null, string $locale = 'he'): string
    {
        $lang = in_array($locale, ['he', 'ar', 'en'], true) ? $locale : 'he';
        $name = trim((string) ($lead?->name ?? ''));
        $agency = trim((string) ($lead?->agency_name ?? ''));

        $baseUrl = rtrim((string) config('app.url', 'https://tourism.asafdigital.com'), '/');
        $registerUrl = $baseUrl . '/register';
        $homeUrl = $baseUrl;

        $greetHe = $name !== '' ? "שלום {$name}" : 'שלום רב';
        $greetAr = $name !== '' ? "مرحباً {$name}" : 'مرحباً بك';
        $greetEn = $name !== '' ? "Hi {$name}" : 'Hello';

        $agencyMentionHe = $agency !== '' ? " עבור *{$agency}*" : '';
        $agencyMentionAr = $agency !== '' ? " لوكالة *{$agency}*" : '';
        $agencyMentionEn = $agency !== '' ? " for *{$agency}*" : '';

        return match ($lang) {
            'ar' => $this->renderArabic($templateKey, $greetAr, $agencyMentionAr, $homeUrl, $registerUrl),
            'en' => $this->renderEnglish($templateKey, $greetEn, $agencyMentionEn, $homeUrl, $registerUrl),
            default => $this->renderHebrew($templateKey, $greetHe, $agencyMentionHe, $homeUrl, $registerUrl),
        };
    }

    protected function renderHebrew(string $key, string $greet, string $agencyMention, string $homeUrl, string $registerUrl): string
    {
        return match ($key) {
            self::TEMPLATE_FREE_TRIAL => "{$greet} 👋\n\n"
                . "רוצה לנהל את כל הלקוחות, הטיסות, המלונות, הצעות המחיר והגבייה במקום אחד מסודר{$agencyMention}?\n\n"
                . "פתחנו עבורך *14 ימי ניסיון מלאים בחינם* במערכת *TOURISM-SALES* — בלי כרטיס אשראי ובלי התחייבות! 🎁\n\n"
                . "✅ פתיחת חשבון תוך דקה\n"
                . "✅ תזכורות אוטומטיות ללקוחות בוואטסאפ, SMS ומייל\n"
                . "✅ קבלות PDF והצעות מחיר ממותגות עם הלוגו שלך\n"
                . "✅ ניהול לידים חכם ודוחות רווחיות בזמן אמת\n\n"
                . "👇 להרשמה מיידית ל-14 ימי ניסיון:\n{$registerUrl}\n\n"
                . "אם תרצה שאפתח לך את החשבון ואסביר לך בשיחה קצרה — פשוט השב כאן 😊",

            self::TEMPLATE_FREE_DEMO => "{$greet} 👋\n\n"
                . "בנינו את *TOURISM-SALES* — מערכת ישראלית חכמה במיוחד לסוכני נסיעות ומשרדי תיירות, שחוסכת שעות של עבודה ידנית באקסל ובוואטסאפ ✈️\n\n"
                . "אשמח להראות לך *הדגמה אישית קצרה של 10 דקות בחינם*{$agencyMention} איך אפשר:\n"
                . "• לשלוח הצעות מחיר מעוצבות שהלקוח מאשר בקליק\n"
                . "• לשלוח תזכורות אוטומטיות לפני טיסה, צ'ק-אין ותוקף דרכון\n"
                . "• לעקוב אחרי יתרות גבייה, רווחיות וקבלות ממותגות\n\n"
                . "מתי נוח לך היום או מחר לשיחה קצרה של 10 דקות? 📞\n"
                . "בינתיים אפשר להציץ במערכת כאן:\n{$homeUrl}",

            self::TEMPLATE_WHATSAPP_HOOK => "{$greet} ✈️\n\n"
                . "הרבה סוכני נסיעות מפסידים לקוחות ותשלומים רק כי הכל מפוזר בין וואטסאפ לאקסל.\n\n"
                . "במערכת החדשה *TOURISM-SALES*{$agencyMention} הכל עובד אוטומטית:\n"
                . "💬 *חיבור ישיר לוואטסאפ העסקי שלך* + שליחת קמפיינים ומבצעים ללקוחות\n"
                . "📄 *הצעות מחיר ופורטל לקוח מעוצב* + קבלות PDF עם הלוגו שלך\n"
                . "🔔 *תזכורות אוטומטיות* לפני טיסה, תוקף דרכון וגבייה\n"
                . "🎯 *ניהול לידים* — אף מתעניין לא נופל בין הכיסאות\n\n"
                . "אפשר לנסות *14 יום בחינם* בלי כרטיס אשראי:\n{$registerUrl}\n\n"
                . "רוצה שאשלח לך סרטון קצר או נתאם הדגמה?",

            self::TEMPLATE_FOLLOWUP => "{$greet} 👋\n\n"
                . "רציתי רק לבדוק איתך בקצרה אם הספקת להציץ במערכת *TOURISM-SALES* לניהול סוכנויות תיירות ✈️\n\n"
                . "עדיין יש לך *14 ימי ניסיון בחינם* ללא התחייבות, ואשמח לעזור לך להקים את החשבון{$agencyMention} תוך כמה דקות.\n\n"
                . "🔗 קישור ישיר למערכת:\n{$registerUrl}\n\n"
                . "אם יש לך שאלה כלשהי — אני זמין כאן בשבילך 😊",

            default => "{$greet} ✈️\n\n"
                . "פתחנו מערכת חדשה וחכמה במיוחד לניהול סוכנויות תיירות — *TOURISM-SALES* (מבית ASAF DIGITAL)!\n\n"
                . "במקום אקסלים והודעות מפוזרות, הכל מנוהל במקום אחד{$agencyMention}:\n"
                . "✅ לקוחות, טיסות, מלונות, דרכונים וצוות סוכנים\n"
                . "✅ הצעות מחיר ממותגות ודפי חבילות נופש שהלקוח מאשר בלחיצה\n"
                . "✅ קבלות PDF מעוצבות, מעקב גבייה ודוחות רווחיות\n"
                . "✅ תזכורות אוטומטיות בוואטסאפ, SMS ומייל לפני הטיסה\n"
                . "✅ ניהול לידים + עבודה בעברית, ערבית ואנגלית\n\n"
                . "🎁 *14 ימי ניסיון בחינם ללא כרטיס אשראי!*\n"
                . "👇 לפרטים ופתיחת חשבון תוך דקה:\n{$homeUrl}\n\n"
                . "אשמח לענות על כל שאלה או לקבוע הדגמה קצרה בחינם 😊",
        };
    }

    protected function renderArabic(string $key, string $greet, string $agencyMention, string $homeUrl, string $registerUrl): string
    {
        return match ($key) {
            self::TEMPLATE_FREE_TRIAL => "{$greet} 👋\n\n"
                . "هل تريد إدارة جميع العملاء، الرحلات، الفنادق، عروض الأسعار والتحصيل في مكان واحد منظم{$agencyMention}؟\n\n"
                . "أتحنا لك *14 يوماً تجربة مجانية بالكامل* في نظام *TOURISM-SALES* — بدون بطاقة ائتمان وبدون التزام! 🎁\n\n"
                . "✅ فتح الحساب خلال دقيقة\n"
                . "✅ تذكيرات تلقائية للعملاء عبر واتساب، SMS والبريد الإلكتروني\n"
                . "✅ إيصالات PDF وعروض أسعار احترافية بشعار وكالتك\n"
                . "✅ إدارة الليدز وتقارير الأرباح لحظياً\n\n"
                . "👇 للتسجيل الفوري للتجربة المجانية:\n{$registerUrl}\n\n"
                . "إذا أحببت أن نفتح لك الحساب مع شرح سريع — فقط رد هنا 😊",

            self::TEMPLATE_FREE_DEMO => "{$greet} 👋\n\n"
                . "طورنا نظام *TOURISM-SALES* خصيصاً لوكالات السياحة والسفر لتوفير ساعات العمل اليدوي على إكسل وواتساب ✈️\n\n"
                . "يسعدني تقديم *عرض توضيحي مجاني لمدة 10 دقائق*{$agencyMention} لتشاهد كيف يمكنك:\n"
                . "• إرسال عروض أسعار احترافية يوافق عليها العميل بضغطة زر\n"
                . "• إرسال تذكيرات تلقائية قبل الرحلة وانتهاء الجواز\n"
                . "• متابعة الدفعات، الأرباح وإصدار إيصالات PDF بشعارك\n\n"
                . "ما الوقت المناسب لك اليوم أو غداً لمكالمة سريعة؟ 📞\n"
                . "ويمكنك الاطلاع على النظام هنا:\n{$homeUrl}",

            self::TEMPLATE_WHATSAPP_HOOK => "{$greet} ✈️\n\n"
                . "الكثير من وكالات السفر تفقد عملاء ومدفوعات لأن العمل مشتت بين واتساب وإكسل.\n\n"
                . "مع نظام *TOURISM-SALES* الجديد{$agencyMention} كل شيء يعمل تلقائياً:\n"
                . "💬 *ربط مباشر لرقم واتساب وكالتك* + إرسال حملات وعروض لعملائك\n"
                . "📄 *عروض أسعار وبوابة عميل احترافية* + إيصالات PDF بشعارك\n"
                . "🔔 *تذكيرات تلقائية* قبل السفر، صلاحية الجواز والمدفوعات\n"
                . "🎯 *إدارة ليدز ذكية* — لن يضيع أي عميل مهتم بعد اليوم\n\n"
                . "جرب النظام *14 يوماً مجاناً* بدون بطاقة ائتمان:\n{$registerUrl}\n\n"
                . "هل تود أن ننسق عرضاً سريعاً للنظام؟",

            self::TEMPLATE_FOLLOWUP => "{$greet} 👋\n\n"
                . "أردت فقط الاطمئنان إن كانت لديك فرصة للاطلاع على نظام *TOURISM-SALES* لإدارة وكالات السياحة ✈️\n\n"
                . "ما زالت *التجربة المجانية لمدة 14 يوماً* متاحة لك بدون أي التزام، ويسعدني مساعدتك في تجهيز الحساب{$agencyMention} خلال دقائق.\n\n"
                . "🔗 رابط مباشر للتسجيل:\n{$registerUrl}\n\n"
                . "أنا هنا لأي استفسار 😊",

            default => "{$greet} ✈️\n\n"
                . "أطلقنا نظاماً جديداً ومتطوراً خصيصاً لإدارة وكالات السياحة والسفر — *TOURISM-SALES* (من ASAF DIGITAL)!\n\n"
                . "بدلاً من ملفات الإكسل والمحادثات المبعثرة، كل شيء في مكان واحد{$agencyMention}:\n"
                . "✅ إدارة العملاء، الرحلات، الفنادق، الجوازات وفريق الموظفين\n"
                . "✅ عروض أسعار وصفحات باقات سياحية يوافق عليها العميل بضغطة زر\n"
                . "✅ إيصالات PDF بشعار الوكالة، متابعة الدفعات وتقارير الأرباح\n"
                . "✅ تذكيرات تلقائية عبر واتساب، SMS والبريد الإلكتروني\n"
                . "✅ إدارة الليدز + دعم كامل للعربية، العبرية والإنجليزية\n\n"
                . "🎁 *تجربة مجانية لمدة 14 يوماً بدون بطاقة ائتمان!*\n"
                . "👇 للتفاصيل وفتح حساب خلال دقيقة:\n{$homeUrl}\n\n"
                . "يسعدني الرد على أي سؤال أو تنسيق عرض توضيحي مجاني 😊",
        };
    }

    protected function renderEnglish(string $key, string $greet, string $agencyMention, string $homeUrl, string $registerUrl): string
    {
        return match ($key) {
            self::TEMPLATE_FREE_TRIAL => "{$greet} 👋\n\n"
                . "Want to manage all customers, flights, hotels, quotes, and payments in one clean workspace{$agencyMention}?\n\n"
                . "We'd love to offer you a *14-day full free trial* of *TOURISM-SALES* — no credit card required! 🎁\n\n"
                . "✅ Ready in 1 minute\n"
                . "✅ Automated WhatsApp, SMS & Email reminders\n"
                . "✅ Branded quotes & PDF receipts with your logo\n"
                . "✅ Lead CRM & live profit reports\n\n"
                . "👇 Start your free 14-day trial:\n{$registerUrl}\n\n"
                . "Reply anytime if you'd like a quick setup walkthrough 😊",

            self::TEMPLATE_FREE_DEMO => "{$greet} 👋\n\n"
                . "We built *TOURISM-SALES* specifically for travel agencies to replace messy spreadsheets and scattered WhatsApp chats ✈️\n\n"
                . "I'd love to give you a *free 10-minute live demo*{$agencyMention} showing how you can:\n"
                . "• Send branded trip quotes clients approve in 1 click\n"
                . "• Automate flight, passport expiry, and payment reminders\n"
                . "• Track payments, net profit, and branded PDF receipts\n\n"
                . "When works best today or tomorrow for a quick 10-min call? 📞\n"
                . "Take a look here:\n{$homeUrl}",

            self::TEMPLATE_WHATSAPP_HOOK => "{$greet} ✈️\n\n"
                . "Many travel agencies lose leads and payments simply because everything is scattered across Excel and WhatsApp.\n\n"
                . "With *TOURISM-SALES*{$agencyMention}, it's all automated:\n"
                . "💬 *Direct Business WhatsApp* + promotional campaigns\n"
                . "📄 *Branded Customer Trip Portals* + PDF receipts\n"
                . "🔔 *Automated Reminders* for flights, passports & balances\n"
                . "🎯 *Built-in Lead CRM* — never miss an inquiry\n\n"
                . "Try it *free for 14 days* (no credit card):\n{$registerUrl}\n\n"
                . "Would you like a quick demo?",

            self::TEMPLATE_FOLLOWUP => "{$greet} 👋\n\n"
                . "Just checking in to see if you had a chance to look at *TOURISM-SALES* for managing your travel agency ✈️\n\n"
                . "Your *14-day free trial* is ready anytime, and I'd be happy to help set up your account{$agencyMention} in minutes.\n\n"
                . "🔗 Direct signup link:\n{$registerUrl}\n\n"
                . "Feel free to reply with any questions 😊",

            default => "{$greet} ✈️\n\n"
                . "We just launched *TOURISM-SALES* (by ASAF DIGITAL) — a modern all-in-one CRM built specifically for travel agencies!\n\n"
                . "Manage everything in one place{$agencyMention}:\n"
                . "✅ Customers, flights, hotels, passports & team permissions\n"
                . "✅ Branded quotes & travel package pages with 1-click approval\n"
                . "✅ Branded PDF receipts, payment tracking & profit analytics\n"
                . "✅ Automated WhatsApp, SMS & Email trip reminders\n"
                . "✅ Built-in Lead CRM in Hebrew, Arabic & English\n\n"
                . "🎁 *14-Day Free Trial — No Credit Card Required!*\n"
                . "👇 Learn more & start in 1 minute:\n{$homeUrl}\n\n"
                . "Reply here for a quick free demo anytime 😊",
        };
    }
}
