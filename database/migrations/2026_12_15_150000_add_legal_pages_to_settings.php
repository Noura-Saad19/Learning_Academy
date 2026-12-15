<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The privacy policy and the terms, written by the academy and kept in settings.
 *
 * The words are the academy's, not the code's: a sentence about how long data is
 * kept may change without a deploy, so the text lives in the settings row and the
 * pages read it from there. What is seeded here is a draft that describes what
 * this application actually does, taken from the code, and it is meant to be read
 * and corrected by the academy before anybody relies on it.
 */
class AddLegalPagesToSettings extends Migration
{
    public function up()
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->longText('privacy_policy')->nullable()->after('tax_rate');
            $table->longText('privacy_policy_ar')->nullable()->after('privacy_policy');
            $table->longText('terms')->nullable()->after('privacy_policy_ar');
            $table->longText('terms_ar')->nullable()->after('terms');
        });

        $settings = DB::table('settings')->first();

        if ($settings === null) {
            return;
        }

        DB::table('settings')->where('id', $settings->id)->update([
            'privacy_policy' => $this->privacyEnglish(),
            'privacy_policy_ar' => $this->privacyArabic(),
            'terms' => $this->termsEnglish(),
            'terms_ar' => $this->termsArabic(),
        ]);
    }

    public function down()
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->dropColumn(['privacy_policy', 'privacy_policy_ar', 'terms', 'terms_ar']);
        });
    }

    private function privacyEnglish(): string
    {
        return <<<'TXT'
What we collect

When you create an account or ask for a place on a course, we keep your name, your email address and, if you give it, your phone number, your speciality and your photo. When you use the academy we also keep what you did: the courses you asked for and whether the academy approved them, the money you paid and how you paid it, the invoices we issued, the reviews you wrote, the certificates you earned, how far you got in each lesson, and the notices we sent you.

Who can see it

The academy's admins see all of it. The trainer who teaches a course sees the name and email address of every student approved on that course, the questions asked on it, and how far each student got. Other students on a course see your first name on the questions you ask, and your full name on a review once the academy has published it. Nobody else sees your account.

Messages through the contact form

When you write to the academy through the contact form we keep what you wrote, the name and address you typed, and the academy's replies. A reply goes by email to the address you typed. That address is not verified: we do not treat it as proof that it belongs to you, and we do not attach the message to an account on the strength of it.

The newsletter

If you tick the newsletter box we keep your email address and the day you subscribed. Nothing is sent to that list yet. The academy's admins can see the list, download it as a file, and remove an address; if you want to come off it, write to the academy through the contact form and the address is removed.

Lists the academy downloads

An admin can download the lists this site holds - students, enrolment requests, payments, revenue, certificates and newsletter subscribers - as a spreadsheet file. Those files are for the academy's own records and are not published anywhere.

Payments

Card payments are taken by Paymob, not by us. Your card number goes to Paymob and never reaches this site, and we do not store it. What we keep is the amount, the way it was paid, and the reference the gateway or the desk gave us, so a payment can be matched to a receipt or a bank line.

What the academy pays trainers

What the academy pays a trainer is recorded here: the amount, the day it was paid, how it was paid, the reference, a note, and which admin recorded it. A trainer sees their own record and what the academy still owes them, and nobody else's.

Certificates

A certificate carries a code. Anyone who has that code can check on our verification page that the certificate is ours and what it was issued for. Nothing else about you is shown there.

Cookies and sessions

We use a session cookie to keep you signed in, a cookie to remember the language you chose, and a token that protects the forms you submit. We do not use advertising cookies and we do not run any analytics on this site.

How long we keep it

There is no automatic deletion here. Your account and its history stay until the academy closes them. The academy archives a student rather than deleting the record, because payments, invoices and certificates have to keep adding up; an archived student leaves the working lists and keeps their history. If you want your account closed, write to the academy through the contact form and we will tell you what can be closed and what has to stay for the record.

Changes

If this policy changes, the new text replaces this page. The date at the top of the page is the last time it changed.
TXT;
    }

    private function privacyArabic(): string
    {
        return <<<'TXT'
ما نجمعه

عند إنشاء حساب أو طلب مقعد في دورة، نحفظ اسمك وبريدك الإلكتروني، وإن كتبتهما: رقم هاتفك وتخصصك وصورتك. وعند استخدامك الأكاديمية نحفظ أيضًا ما فعلته: الدورات التي طلبتها وهل اعتمدتها الأكاديمية، والمبالغ التي دفعتها وطريقة الدفع، والفواتير التي أصدرناها، والمراجعات التي كتبتها، والشهادات التي حصلت عليها، ومدى تقدمك في كل درس، والإشعارات التي أرسلناها إليك.

من يراها

مسؤولو الأكاديمية يرون كل ذلك. والمدرّب الذي يدرّس دورة يرى اسم كل طالب معتمد فيها وبريده الإلكتروني، والأسئلة المطروحة عليها، ومدى تقدم كل طالب. وطلاب الدورة الآخرون يرون اسمك الأول في الأسئلة التي تطرحها، واسمك الكامل في المراجعة بعد أن تنشرها الأكاديمية. ولا يرى حسابك أحد غيرهم.

رسائل نموذج التواصل

عندما تكتب إلى الأكاديمية من نموذج التواصل نحفظ ما كتبته، والاسم والعنوان الذين كتبتهما، وجواب الأكاديمية. ويُرسل الجواب بالبريد إلى العنوان الذي كتبته. وهذا العنوان غير موثّق: لا نعتبره دليلًا على أنه لك، ولا نربط الرسالة بحساب بناءً عليه.

النشرة البريدية

إذا اخترت مربع النشرة نحفظ بريدك الإلكتروني وتاريخ اشتراكك. ولا يُرسل إلى هذه القائمة شيء بعد. ويستطيع مسؤولو الأكاديمية رؤية القائمة وتنزيلها كملف وإزالة عنوان منها؛ وإن أردت الخروج منها فاكتب إلى الأكاديمية من نموذج التواصل وتُزال.

القوائم التي تنزّلها الأكاديمية

يستطيع المسؤول تنزيل القوائم التي يحفظها هذا الموقع — الطلاب وطلبات الالتحاق والمدفوعات والإيرادات والشهادات والمشتركين في النشرة — في ملف جدول. وهذه الملفات لسجلات الأكاديمية وحدها ولا تُنشر في أي مكان.

المدفوعات

الدفع بالبطاقة تتولاه شركة Paymob لا نحن. رقم بطاقتك يذهب إلى Paymob ولا يصل إلى هذا الموقع، ولا نحفظه. أما ما نحفظه فهو المبلغ وطريقة الدفع والمرجع الذي أعطاه لنا gateway الدفع أو المكتب، حتى تُطابَق الدفعة بإيصال أو بكشف بنكي.

ما تدفعه الأكاديمية للمدربين

يُسجَّل هنا ما تدفعه الأكاديمية للمدرب: المبلغ، ويوم دفعه، وطريقة دفعه، والمرجع، وملاحظة، والمسؤول الذي سجّله. ويرى المدرب سجله هو وما بقي له عند الأكاديمية، ولا يرى سجل غيره.

الشهادات

تحمل الشهادة رمزًا. ومن يملك هذا الرمز يستطيع أن يتحقق في صفحة التحقق لدينا من أن الشهادة شهادتنا ومن الغرض الذي صدرت من أجله. ولا يظهر هناك شيء آخر عنك.

ملفات تعريف الارتباط والجلسات

نستخدم ملف جلسة ليبقى دخولك قائمًا، وملفًا لتذكّر اللغة التي اخترتها، ورمزًا يحمي النماذج التي ترسلها. ولا نستخدم ملفات إعلانية ولا أي أداة تحليلات على هذا الموقع.

مدة الاحتفاظ

لا يوجد حذف تلقائي هنا. يبقى حسابك وسجله إلى أن تغلقه الأكاديمية. وتؤرشف الأكاديمية الطالب بدل حذف سجله، لأن المدفوعات والفواتير والشهادات يجب أن تبقى متوافقة؛ فالطالب المؤرشف يخرج من القوائم العاملة ويحتفظ بسجله. وإن أردت إغلاق حسابك فاكتب إلى الأكاديمية من نموذج التواصل، وسنخبرك بما يمكن إغلاقه وما يجب أن يبقى للسجل.

التغييرات

إذا تغيّرت هذه السياسة حلّ النص الجديد محل هذه الصفحة. والتاريخ أعلى الصفحة هو آخر مرة تغيّرت فيها.
TXT;
    }

    private function termsEnglish(): string
    {
        return <<<'TXT'
The academy

These terms cover this website and the courses the academy offers through it. By creating an account or asking for a place on a course you accept them.

Asking for a place

Asking for a place is a request, not a purchase. The academy approves or refuses each request, and a place is held for you only while its hold lasts. If the course is full your request waits in the queue, and the academy offers places from that queue when one frees up.

Prices and payment

The price shown on a course page is what the student pays, in the academy's currency. Payment is taken by Paymob or at the academy's desk; the place is confirmed when the money has arrived. Coupon codes lower the price before payment. A code may be withdrawn, and a code a trainer wrote only works on that trainer's own courses and only after the academy has approved it.

Refunds

A refund is recorded against the payment it belongs to, with the amount and the way it was returned. Whether a refund is given, and how much, is the academy's decision; the record of what was returned stays on the payment.

Access to a course

Your lessons open when the academy approves your place and your payment is in. If the academy archives a course, its lessons close to students; the record of your enrolment, payments and certificate stays.

Certificates

A certificate is issued when every lesson of a course is marked complete. It carries a code, and anyone with the code can verify it on our verification page. A certificate belongs to the student it names and cannot be transferred.

Reviews

A review you write is published after the academy reads it. The academy may refuse one with a reason, and the reason is shown to you.

Your account

Keep your password to yourself and do not share your account. Tell the academy through the contact form if you think somebody else has used it.

Changes

If these terms change, the new text replaces this page, and the date at the top is the last time it changed.
TXT;
    }

    private function termsArabic(): string
    {
        return <<<'TXT'
الأكاديمية

تسري هذه الشروط على هذا الموقع وعلى الدورات التي تقدّمها الأكاديمية من خلاله. وبإنشاء حساب أو طلب مقعد في دورة فإنك تقبلها.

طلب المقعد

طلب المقعد طلبٌ لا شراء. تعتمد الأكاديمية كل طلب أو ترفضه، ولا يُحفظ لك المقعد إلا مدة الحفظ المحددة. وإذا امتلأت الدورة بقي طلبك في قائمة الانتظار، وتعرض الأكاديمية المقاعد من تلك القائمة عند توفّر مقعد.

الأسعار والدفع

السعر المعروض في صفحة الدورة هو ما يدفعه الطالب، بعملة الأكاديمية. ويُحصَّل الدفع عن طريق Paymob أو في مكتب الأكاديمية، ويُثبَّت المقعد عند وصول المبلغ. وأكواد الخصم تخفض السعر قبل الدفع. ويمكن سحب الكود، والكود الذي يكتبه المدرّب لا يعمل إلا على دورات ذلك المدرّب وبعد اعتماد الأكاديمية له.

المبالغ المستردة

يُسجَّل المبلغ المسترد على الدفعة التي يخصها، بمقداره وطريقة إعادته. أما هل يُرد المبلغ وكم، فقرار الأكاديمية؛ ويبقى سجل ما أُعيد على الدفعة.

الوصول إلى الدورة

تُفتح دروسك عندما تعتمد الأكاديمية طلبك ويصل دفعك. وإذا أرشفت الأكاديمية دورة أُغلقت دروسها أمام الطلاب، ويبقى سجل التحاقك ومدفوعاتك وشهادتك.

الشهادات

تُصدر الشهادة عند إتمام كل دروس الدورة. وتحمل رمزًا، ويستطيع من يملكه التحقق منها في صفحة التحقق لدينا. والشهادة تخص الطالب المذكور فيها ولا تُنقل إلى غيره.

المراجعات

تُنشر مراجعتك بعد أن تقرأها الأكاديمية. ويمكنها رفض المراجعة مع ذكر السبب، ويُعرض السبب لك.

حسابك

احفظ كلمة مرورك ولا تشارك حسابك. وأبلغ الأكاديمية من نموذج التواصل إن ظننت أن غيرك استخدمه.

التغييرات

إذا تغيّرت هذه الشروط حلّ النص الجديد محل هذه الصفحة، والتاريخ أعلاها هو آخر مرة تغيّرت فيها.
TXT;
    }
}
