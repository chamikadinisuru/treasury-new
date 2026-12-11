<?php
/**
 * Department of Provincial Treasury - North Western Province
 * Super Admin Management Dashboard - Trilingual Dictionary (English, Sinhala, Tamil)
 */

if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

$GLOBALS['admin_i18n'] = [
    'en' => [
        // Brand & System
        'brand_main' => 'PROVINCIAL TREASURY',
        'brand_sub' => 'NORTH WESTERN PROVINCE',
        'super_admin' => 'SUPER ADMIN',
        'all_units' => 'Provincial Treasury (All Units)',
        
        // Navigation
        'nav_dashboard' => 'Dashboard',
        'nav_directives' => 'All Directives & Circulars',
        'nav_publish' => 'Publish New Directive',
        'nav_announcements' => 'Live Announcements',
        'nav_inquiries' => 'Citizen Inquiries',
        'nav_users' => 'Council Users & Staff',
        'nav_divisions' => 'Treasury Divisions',
        'nav_profile' => 'Officer Profile & Security',
        'nav_settings' => 'Website Settings',
        'nav_portal' => 'Live Public Portal',
        'nav_signout' => 'Sign Out',

        // Topbar
        'top_welcome' => 'Welcome, Treasury System Administrator',
        'top_sub' => 'Council Central Secretariat • Provincial Treasury NWP',
        'top_signout' => 'Sign Out',

        // 4 Metric Cards
        'metric_circulars_title' => 'Circulars & Rate Books',
        'metric_circulars_sub' => 'Official gazettes, circulars & rate books',
        'metric_circulars_btn' => 'Manage ➔',

        'metric_inquiries_title' => 'Citizen Inquiries Received',
        'metric_inquiries_sub' => 'Public financial inquiries & petitions',
        'metric_inquiries_btn' => 'Review ➔',

        'metric_announcements_title' => 'Live Announcements',
        'metric_announcements_sub' => 'Public broadcasts & urgent notices',
        'metric_announcements_btn' => 'Launch ➔',

        'metric_divisions_title' => 'Treasury Divisions',
        'metric_divisions_sub' => 'Provincial financial statutory units',
        'metric_divisions_btn' => 'Explore ➔',

        // Analytics Charts
        'chart_directives_title' => 'Directives by Classification',
        'chart_directives_sub' => 'Distribution of publications by category & type',
        'chart_live_dist' => 'Live Distribution',
        'chart_center_directives' => 'DIRECTIVES',
        'chart_legend_ratebooks' => 'Rate Books & Codes',
        'chart_legend_circulars' => 'Circulars',
        'chart_legend_forms' => 'Applications & Forms',
        'chart_legend_vouchers' => 'Vouchers, Reports & RTI',

        'chart_circulars_div_title' => 'Circulars by Division',
        'chart_circulars_div_sub' => 'Document publication volume across treasury branches',
        'chart_live_count' => 'Live Count',
        'div_revenue' => 'Revenue',
        'div_accounts' => 'Accounts',
        'div_budget' => 'Budget',
        'div_audit' => 'Audit',
        'div_admin_it' => 'Admin & IT',

        // Recent Inquiries Table
        'recent_inquiries_title' => 'Recent Citizen Inquiries',
        'recent_inquiries_sub' => 'Latest inquiries and petitions submitted by citizens',
        'btn_view_all_inquiries' => 'View All Inquiries ➔',
        'tbl_id' => 'ID',
        'tbl_datetime' => 'Date & Time',
        'tbl_citizen_name' => 'Citizen Name',
        'tbl_contact' => 'Contact (Email / Phone)',
        'tbl_division' => 'Division',
        'tbl_message_details' => 'Message Details',
        'tbl_no_recent_inquiries' => 'No recent citizen inquiries.',

        // Directives Table Tab
        'directives_head_title' => 'All Wayamba Treasury Directives & Circulars',
        'directives_head_sub' => 'Manage official treasury rate books, circulars, and financial instructions',
        'directives_showing' => 'Showing',
        'directives_of' => 'of',
        'directives_total' => 'directives',
        'btn_publish_directive' => '➕ Publish New Directive',
        'filter_all' => 'All Directives',
        'filter_circulars' => '📜 Circulars',
        'filter_prints' => '📖 Prints & Rate Books',
        'filter_payment' => '💳 Payment & Vouchers',
        'filter_formats' => '📝 Formats & Forms',
        'filter_rti' => '⚖️ RTI Documents',
        'filter_search_placeholder' => 'Search by title, ref no...',
        'tbl_ref_no' => 'Ref No',
        'tbl_directive_title' => 'Directive Title',
        'tbl_category' => 'Category',
        'tbl_issue_date' => 'Issue Date',
        'tbl_file_type' => 'File Type',
        'tbl_action' => 'Action',
        'btn_delete' => '🗑 Delete',
        'msg_no_directives' => 'No directives found',
        'msg_no_directives_sub' => 'No directives match the selected category filter or search query.',
        'btn_reset_filters' => 'Reset Filters',

        // Publish Directive Form Tab
        'pub_title' => 'Publish New Treasury Directive',
        'pub_sub' => 'Issue and publish official circulars, rate books, guidelines, and statutory documents',
        'btn_view_all_docs' => '📑 View All Directives',
        'panel_meta' => '📋 Directive Classification & Scope',
        'lbl_ref_no' => 'Reference Number *',
        'lbl_category' => 'Directive Category *',
        'lbl_title' => 'Directive Title *',
        'lbl_division' => 'Treasury Division *',
        'lbl_issue_date' => 'Issue Date',
        'lbl_target_scope' => 'Applicable Units / Target Scope',
        'panel_attachment' => '📎 Document Attachment & Optimization',
        'lbl_choose_file' => 'Attach Circular / Document (PDF, DOCX, ZIP, JPG, PNG)',
        'lbl_gd_info' => 'Smart GD Compression: Auto-downscales and compresses uploaded images/pages to reduce file size up to 98%.',
        'lbl_manual_type' => 'Manual Type (Fallback)',
        'lbl_manual_size' => 'Manual Size (Fallback)',
        'btn_cancel' => 'Cancel',
        'btn_publish_submit' => '🚀 Publish Directive to Portal',

        // Announcements Tab
        'ann_title' => 'Alerts & Live Ticker Broadcast',
        'ann_sub' => 'This text scrolls in real-time across the top ribbon of the public portal in 3 languages.',
        'btn_auto_translate' => 'Auto-Translate All Languages',
        'lbl_smart_single_lang' => 'Smart Single-Language Input & Auto-Translation',
        'lbl_smart_single_desc' => 'Type in ANY one language below. It automatically translates across Sinhala, English, and Tamil!',
        'lbl_ann_en' => 'English Announcement',
        'lbl_ann_si' => 'Sinhala Announcement (සිංහල)',
        'lbl_ann_ta' => 'Tamil Announcement (தமிழ்)',
        'btn_translate_from_en' => 'Translate from English',
        'btn_translate_from_si' => 'සිංහලෙන් පරිවර්‍තනය කරන්න',
        'btn_translate_from_ta' => 'தமிழிலிருந்து மொழிபெயர்க்கவும்',
        'btn_save_publish_ticker' => 'Save & Publish to Home Ticker',

        // Citizen Inquiries Tab
        'inq_head_title' => 'Citizen Inquiries & Petitions',
        'inq_head_sub' => 'Inquiries received through the public contact portal (MySQL: treasury_inquiries)',
        'tbl_status' => 'Status',
        'tbl_no_inquiries' => 'No citizen inquiries currently in the database.',

        // Treasury Divisions Tab
        'div_head_title' => 'Provincial Treasury Divisions',
        'div_head_sub' => 'Core operational branches managing provincial finance',
        'btn_add_division' => '➕ Add New Division',

        // Officer Profile & Security Tab
        'profile_head_title' => 'Officer Profile & Security',
        'profile_head_sub' => 'Manage identity, contact information, and security credentials',
        'lbl_identity' => 'Officer Identity & Profile',
        'lbl_full_name' => 'FULL NAME',
        'lbl_username' => 'USERNAME',
        'lbl_phone' => 'OFFICIAL CONTACT NO (PHONE)',
        'lbl_email' => 'OFFICIAL EMAIL ADDRESS',
        'lbl_change_photo' => 'Change Photo',
        'lbl_remove_photo' => 'Remove photo',
        'btn_save_profile' => 'Save Profile Changes',
        'lbl_account_security' => 'Account Security',
        'lbl_security_desc' => 'Use a strong password with letters, numbers, and symbols to protect administrative publishing permissions.',
        'lbl_curr_pass' => 'CURRENT PASSWORD',
        'lbl_new_pass' => 'NEW PASSWORD',
        'lbl_conf_pass' => 'CONFIRM NEW PASSWORD',
        'btn_update_pass' => 'Update Password',

        // Council Users Tab
        'users_head_title' => 'Council Users & Staff',
        'users_head_sub' => 'Manage administrative staff accounts and access roles',
        'btn_add_user' => '➕ Add New User',

        // Toast Messages
        'toast_welcome_back' => 'Welcome back, Treasury System Administrator!'
    ],

    'si' => [
        // Brand & System
        'brand_main' => 'පළාත් භාණ්ඩාගාරය',
        'brand_sub' => 'වයඹ පළාත් සභාව',
        'super_admin' => 'ප්‍රධාන පරිපාලක',
        'all_units' => 'පළාත් භාණ්ඩාගාරය (සියලු අංශ)',

        // Navigation
        'nav_dashboard' => 'පාලක පුවරුව',
        'nav_directives' => 'සියලු වක්‍රලේඛ හා නියෝග',
        'nav_publish' => 'නව නියෝගයක් නිකුත් කිරීම',
        'nav_announcements' => 'සජීවී නිවේදන',
        'nav_inquiries' => 'පුරවැසි විමසීම්',
        'nav_users' => 'කාර්‍ය මණ්ඩලය හා පරිශීලකයින්',
        'nav_divisions' => 'භාණ්ඩාගාර අංශ',
        'nav_profile' => 'නිලධාරී පැතිකඩ සහ ආරක්ෂාව',
        'nav_settings' => 'වෙබ් අඩවි සැකසුම්',
        'nav_portal' => 'මහජන වෙබ් අඩවිය',
        'nav_signout' => 'පද්ධතියෙන් ඉවත් වන්න',

        // Topbar
        'top_welcome' => 'ආයුබෝවන්, භාණ්ඩාගාර පද්ධති පරිපාලක',
        'top_sub' => 'පළාත් සභා ප්‍රධාන ලේකම් කාර්‍යාලය • වයඹ පළාත් භාණ්ඩාගාරය',
        'top_signout' => 'ඉවත් වන්න',

        // 4 Metric Cards
        'metric_circulars_title' => 'වක්‍රලේඛ හා අත්පොත්',
        'metric_circulars_sub' => 'නිල ගැසට්, වක්‍රලේඛ සහ අත්පොත්',
        'metric_circulars_btn' => 'කළමනාකරණය ➔',

        'metric_inquiries_title' => 'ලැබුණු පුරවැසි විමසීම්',
        'metric_inquiries_sub' => 'මහජන මූල්‍ය විමසීම් සහ පෙත්සම්',
        'metric_inquiries_btn' => 'සමාලෝචනය ➔',

        'metric_announcements_title' => 'සජීවී නිවේදන',
        'metric_announcements_sub' => 'මහජන විකාශන සහ හදිසි දැන්වීම්',
        'metric_announcements_btn' => 'විකාශය ➔',

        'metric_divisions_title' => 'භාණ්ඩාගාර අංශ',
        'metric_divisions_sub' => 'පළාත් මූල්‍ය ව්‍යවස්ථාපිත අංශ',
        'metric_divisions_btn' => 'ගවේෂණය ➔',

        // Analytics Charts
        'chart_directives_title' => 'වර්‍ගීකරණය අනුව නියෝග',
        'chart_directives_sub' => 'ප්‍රකාශන කාණ්ඩ හා වර්‍ග අනුව බෙදී යාම',
        'chart_live_dist' => 'සජීවී ව්‍යාප්තිය',
        'chart_center_directives' => 'නියෝග',
        'chart_legend_ratebooks' => 'අත්පොත් සහ සම්මත සංග්‍රහ',
        'chart_legend_circulars' => 'චක්‍රලේඛ',
        'chart_legend_forms' => 'අයදුම්පත් සහ ආකෘති',
        'chart_legend_vouchers' => 'වවුචර්, වාර්‍තා සහ RTI',

        'chart_circulars_div_title' => 'අංශය අනුව චක්‍රලේඛ',
        'chart_circulars_div_sub' => 'භාණ්ඩාගාර ශාඛා අනුව ලේඛන ප්‍රකාශන ප්‍රමාණය',
        'chart_live_count' => 'සජීවී ගණන',
        'div_revenue' => 'ආදායම්',
        'div_accounts' => 'ගිණුම්',
        'div_budget' => 'අයවැය',
        'div_audit' => 'විගණන',
        'div_admin_it' => 'පාලන සහ IT',

        // Recent Inquiries Table
        'recent_inquiries_title' => 'නවතම පුරවැසි විමසීම්',
        'recent_inquiries_sub' => 'පුරවැසියන් විසින් ඉදිරිපත් කරන ලද නවතම විමසීම් සහ පෙත්සම්',
        'btn_view_all_inquiries' => 'සියලු විමසීම් බලන්න ➔',
        'tbl_id' => 'අංකය',
        'tbl_datetime' => 'දිනය සහ වේලාව',
        'tbl_citizen_name' => 'පුරවැසියාගේ නම',
        'tbl_contact' => 'සම්බන්ධතාව (විද්‍යුත් තැපෑල / දුරකථන)',
        'tbl_division' => 'අංශය',
        'tbl_message_details' => 'විමසීම් විස්තරය',
        'tbl_no_recent_inquiries' => 'මෑතකදී ලැබුණු පුරවැසි විමසීම් නොමැත.',

        // Directives Table Tab
        'directives_head_title' => 'සියලු වයඹ භාණ්ඩාගාර නියෝග සහ චක්‍රලේඛ',
        'directives_head_sub' => 'නිල භාණ්ඩාගාර අත්පොත්, චක්‍රලේඛ සහ මූල්‍ය උපදෙස් කළමනාකරණය කරන්න',
        'directives_showing' => 'පෙන්වන්නේ',
        'directives_of' => 'න්',
        'directives_total' => 'නියෝග',
        'btn_publish_directive' => '➕ නව නියෝගයක් නිකුත් කරන්න',
        'filter_all' => 'සියලු නියෝග',
        'filter_circulars' => '📜 චක්‍රලේඛ',
        'filter_prints' => '📖 මුද්‍රණ සහ අත්පොත්',
        'filter_payment' => '💳 ගෙවීම් සහ වවුචර්',
        'filter_formats' => '📝 ආකෘති සහ අයදුම්පත්',
        'filter_rti' => '⚖️ RTI ලේඛන',
        'filter_search_placeholder' => 'මාතෘකාව හෝ අංකය අනුව සොයන්න...',
        'tbl_ref_no' => 'යොමු අංකය',
        'tbl_directive_title' => 'නියෝගයේ මාතෘකාව',
        'tbl_category' => 'ප්‍රවර්‍ගය',
        'tbl_issue_date' => 'නිකුත් කළ දිනය',
        'tbl_file_type' => 'ගොනු වර්‍ගය',
        'tbl_action' => 'ක්‍රියාවලිය',
        'btn_delete' => '🗑 මකන්න',
        'msg_no_directives' => 'නියෝග කිසිවක් හමු නොවීය',
        'msg_no_directives_sub' => 'තෝරාගත් ප්‍රවර්‍ගයට හෝ සෙවුමට ගැලපෙන නියෝග කිසිවක් නොමැත.',
        'btn_reset_filters' => 'පෙරහන් යළි සකසන්න',

        // Publish Directive Form Tab
        'pub_title' => 'නව භාණ්ඩාගාර නියෝගයක් නිකුත් කිරීම',
        'pub_sub' => 'නිල චක්‍රලේඛ, අත්පොත්, මාර්‍ගෝපදේශ සහ ව්‍යවස්ථාපිත ලේඛන නිකුත් කර ප්‍රකාශයට පත් කරන්න',
        'btn_view_all_docs' => '📑 සියලු නියෝග බලන්න',
        'panel_meta' => '📋 නියෝග වර්‍ගීකරණය සහ විෂය පථය',
        'lbl_ref_no' => 'යොමු අංකය *',
        'lbl_category' => 'නියෝගයේ ප්‍රවර්‍ගය *',
        'lbl_title' => 'නියෝගයේ මාතෘකාව *',
        'lbl_division' => 'භාණ්ඩාගාර අංශය *',
        'lbl_issue_date' => 'නිකුත් කළ දිනය',
        'lbl_target_scope' => 'අදාළ ආයතන / ඉලක්කගත විෂය පථය',
        'panel_attachment' => '📎 ලේඛන ඇමිණුම සහ ප්‍රශස්තකරණය',
        'lbl_choose_file' => 'චක්‍රලේඛය හෝ ලේඛනය අමුණන්න (PDF, DOCX, ZIP, JPG, PNG)',
        'lbl_gd_info' => 'ස්මාර්‌ට් GD සම්පීඩනය: ගොනු ප්‍රමාණය 98% දක්වා අඩු කිරීම සඳහා උඩුගත කළ පින්තූර ස්වයංක්‍රීයව සම්පීඩනය කෙරේ.',
        'lbl_manual_type' => 'ගොනු වර්‍ගය (Fallback)',
        'lbl_manual_size' => 'ගොනු ප්‍රමාණය (Fallback)',
        'btn_cancel' => 'අවලංගු කරන්න',
        'btn_publish_submit' => '🚀 නියෝගය පද්ධතියට එක් කරන්න',

        // Announcements Tab
        'ann_title' => 'විශේෂ නිවේදන හා සජීවී විකාශය',
        'ann_sub' => 'මෙම පාඨය මහජන වෙබ් අඩවියේ ඉහළ තීරුවේ භාෂා 3 කින් සජීවීව ධාවනය වේ.',
        'btn_auto_translate' => 'සියලු භාෂාවලට ස්වයංක්‍රීයව පරිවර්‍තනය කරන්න',
        'lbl_smart_single_lang' => 'ස්මාර්‌ට් ඒක-භාෂා ආදානය සහ ස්වයංක්‍රීය පරිවර්‍තනය',
        'lbl_smart_single_desc' => 'පහත ඕනෑම එක් භාෂාවකින් ටයිප් කරන්න. එය ස්වයංක්‍රීයව සිංහල, ඉංග්‍රීසි සහ දෙමළ භාෂාවලට පරිවර්‍තනය වේ!',
        'lbl_ann_en' => 'English Announcement (ඉංග්‍රීසි)',
        'lbl_ann_si' => 'Sinhala Announcement (සිංහල)',
        'lbl_ann_ta' => 'Tamil Announcement (දෙමළ)',
        'btn_translate_from_en' => 'Translate from English',
        'btn_translate_from_si' => 'සිංහලෙන් පරිවර්‍තනය කරන්න',
        'btn_translate_from_ta' => 'දෙමළෙන් පරිවර්‍තනය කරන්න',
        'btn_save_publish_ticker' => 'සුරකින්න සහ ප්‍රධාන පිටුවේ පළ කරන්න',

        // Citizen Inquiries Tab
        'inq_head_title' => 'පුරවැසි විමසීම් සහ පෙත්සම්',
        'inq_head_sub' => 'මහජන සම්බන්ධතා පිටුව හරහා ලැබුණු විමසීම් (MySQL: treasury_inquiries)',
        'tbl_status' => 'තත්ත්වය',
        'tbl_no_inquiries' => 'දැනට දත්ත ගබඩාවේ කිසිදු පුරවැසි විමසීමක් නොමැත.',

        // Treasury Divisions Tab
        'div_head_title' => 'වයඹ පළාත් භාණ්ඩාගාර අංශ',
        'div_head_sub' => 'පළාත් මූල්‍ය පරිපාලනය මෙහෙයවන ප්‍රධාන මෙහෙයුම් අංශ',
        'btn_add_division' => '➕ නව අංශයක් එක් කරන්න',

        // Officer Profile & Security Tab
        'profile_head_title' => 'නිලධාරී පැතිකඩ සහ ආරක්ෂාව',
        'profile_head_sub' => 'අනන්‍යතාවය, සම්බන්ධතා තොරතුරු සහ පිවිසුම් මුරපද කළමනාකරණය කරන්න',
        'lbl_identity' => 'නිලධාරී අනන්‍යතාවය සහ පැතිකඩ',
        'lbl_full_name' => 'සම්පූර්‍ණ නම',
        'lbl_username' => 'පරිශීලක නාමය',
        'lbl_phone' => 'නිල දුරකථන අංකය',
        'lbl_email' => 'නිල විද්‍යුත් තැපෑල',
        'lbl_change_photo' => 'ඡායාරූපය මාරු කරන්න',
        'lbl_remove_photo' => 'ඡායාරූපය ඉවත් කරන්න',
        'btn_save_profile' => 'පැතිකඩ වෙනස්කම් සුරකින්න',
        'lbl_account_security' => 'ගිණුමේ ආරක්ෂාව',
        'lbl_security_desc' => 'පරිපාලන ප්‍රකාශන අවසර ආරක්ෂා කර ගැනීම සඳහා අකුරු, අංක සහ සංකේත සහිත ප්‍රබල මුරපදයක් භාවිත කරන්න.',
        'lbl_curr_pass' => 'වත්මන් මුරපදය',
        'lbl_new_pass' => 'නව මුරපදය',
        'lbl_conf_pass' => 'නව මුරපදය තහවුරු කරන්න',
        'btn_update_pass' => 'මුරපදය යාවත්කාලීන කරන්න',

        // Council Users Tab
        'users_head_title' => 'කාර්‍ය මණ්ඩලය සහ පරිශීලකයින්',
        'users_head_sub' => 'පරිපාලන කාර්‍ය මණ්ඩල ගිණුම් සහ පිවිසුම් භූමිකාවන් කළමනාකරණය කරන්න',
        'btn_add_user' => '➕ නව පරිශීලකයෙකු එක් කරන්න',

        // Toast Messages
        'toast_welcome_back' => 'නැවත සාදරයෙන් පිළිගනිමු, භාණ්ඩාගාර පද්ධති පරිපාලක!'
    ],

    'ta' => [
        // Brand & System
        'brand_main' => 'மாகாண திறைசேரி',
        'brand_sub' => 'வடமேல் மாகாண சபை',
        'super_admin' => 'சூப்பர் நிர்வாகி',
        'all_units' => 'மாகாண திறைசேரி (அனைத்து பிரிவுகளும்)',

        // Navigation
        'nav_dashboard' => 'டாஷ்போர்டு',
        'nav_directives' => 'அனைத்து சுற்றறிக்கைகள்',
        'nav_publish' => 'புதிய கட்டளை வெளியிடுக',
        'nav_announcements' => 'நேரடி அறிவிப்புகள்',
        'nav_inquiries' => 'பிரஜைகள் விசாரணைகள்',
        'nav_users' => 'சபை பயனர்கள் & ஊழியர்கள்',
        'nav_divisions' => 'திறைசேரி பிரிவுகள்',
        'nav_profile' => 'சுயவிவரம் & பாதுகாப்பு',
        'nav_settings' => 'இணையதள அமைப்புகள்',
        'nav_portal' => 'நேரடி பொது போர்டல்',
        'nav_signout' => 'வெளியேறு',

        // Topbar
        'top_welcome' => 'வரவேற்கிறோம், திறைசேரி கணினி நிர்வாகி',
        'top_sub' => 'மாகாண சபை பிரதம செயலகம் • வடமேல் மாகாண திறைசேரி',
        'top_signout' => 'வெளியேறு',

        // 4 Metric Cards
        'metric_circulars_title' => 'சுற்றறிக்கைகள் & கையேடுகள்',
        'metric_circulars_sub' => 'அரசிதழ்கள், சுற்றறிக்கைகள் மற்றும் கையேடுகள்',
        'metric_circulars_btn' => 'நிர்வகி ➔',

        'metric_inquiries_title' => 'பெறப்பட்ட பிரஜைகள் விசாரணைகள்',
        'metric_inquiries_sub' => 'பொது நிதி விசாரணைகள் மற்றும் மனுக்கள்',
        'metric_inquiries_btn' => 'மதிப்பாய்வு ➔',

        'metric_announcements_title' => 'நேரடி அறிவிப்புகள்',
        'metric_announcements_sub' => 'பொது ஒளிபரப்புகள் மற்றும் அவசர அறிவிப்புகள்',
        'metric_announcements_btn' => 'தொடங்கு ➔',

        'metric_divisions_title' => 'திறைசேரி பிரிவுகள்',
        'metric_divisions_sub' => 'மாகாண நிதி சட்டரீதியான பிரிவுகள்',
        'metric_divisions_btn' => 'ஆராயுங்கள் ➔',

        // Analytics Charts
        'chart_directives_title' => 'வகைப்படுத்தலின்படி கட்டளைகள்',
        'chart_directives_sub' => 'வெளியீடுகளின் வகை விநியோகம்',
        'chart_live_dist' => 'நேரடி விநியோகம்',
        'chart_center_directives' => 'கட்டளைகள்',
        'chart_legend_ratebooks' => 'கையேடுகள் & குறியீடுகள்',
        'chart_legend_circulars' => 'சுற்றறிக்கைகள்',
        'chart_legend_forms' => 'விண்ணப்பங்கள் & படிவங்கள்',
        'chart_legend_vouchers' => 'பற்றுச்சீட்டுகள் & அறிக்கைகள்',

        'chart_circulars_div_title' => 'பிரிவின்படி சுற்றறிக்கைகள்',
        'chart_circulars_div_sub' => 'திறைசேரி கிளைகளின் ஆவண வெளியீட்டு அளவு',
        'chart_live_count' => 'நேரடி எண்ணிக்கை',
        'div_revenue' => 'வருவாய்',
        'div_accounts' => 'கணக்குகள்',
        'div_budget' => 'பட்ஜெட்',
        'div_audit' => 'தணிக்கை',
        'div_admin_it' => 'நிர்வாகம் & IT',

        // Recent Inquiries Table
        'recent_inquiries_title' => 'சமீபத்திய பிரஜைகள் விசாரணைகள்',
        'recent_inquiries_sub' => 'பிரஜைகளால் சமர்ப்பிக்கப்பட்ட சமீபத்திய விசாரணைகள்',
        'btn_view_all_inquiries' => 'அனைத்து விசாரணைகளையும் பார்க்க ➔',
        'tbl_id' => 'எண்',
        'tbl_datetime' => 'தேதி & நேரம்',
        'tbl_citizen_name' => 'பிரஜை பெயர்',
        'tbl_contact' => 'தொடர்பு (மின்னஞ்சல் / தொலைபேசி)',
        'tbl_division' => 'பிரிவு',
        'tbl_message_details' => 'செய்தி விவரங்கள்',
        'tbl_no_recent_inquiries' => 'சமீபத்திய பிரஜைகள் விசாரணைகள் எதுவும் இல்லை.',

        // Directives Table Tab
        'directives_head_title' => 'அனைத்து வடமேல் திறைசேரி கட்டளைகள் & சுற்றறிக்கைகள்',
        'directives_head_sub' => 'அதிகாரபூர்வ திறைசேரி கையேடுகள், சுற்றறிக்கைகள் & நிதி வழிமுறைகளை நிர்வகிக்கவும்',
        'directives_showing' => 'காட்டப்படுகிறது',
        'directives_of' => 'இல்',
        'directives_total' => 'கட்டளைகள்',
        'btn_publish_directive' => '➕ புதிய கட்டளை வெளியிடுக',
        'filter_all' => 'அனைத்து கட்டளைகள்',
        'filter_circulars' => '📜 சுற்றறிக்கைகள்',
        'filter_prints' => '📖 கையேடுகள் & அச்சிட்டுகள்',
        'filter_payment' => '💳 கொடுப்பனவு & பற்றுச்சீட்டுகள்',
        'filter_formats' => '📝 படிவங்கள் & வடிவங்கள்',
        'filter_rti' => '⚖️ தகவல் அறியும் உரிமை',
        'filter_search_placeholder' => 'தலைப்பு அல்லது குறிப்பு எண் மூலம் தேடவும்...',
        'tbl_ref_no' => 'குறிப்பு எண்',
        'tbl_directive_title' => 'கட்டளை தலைப்பு',
        'tbl_category' => 'வகை',
        'tbl_issue_date' => 'வெளியீட்டு தேதி',
        'tbl_file_type' => 'கோப்பு வகை',
        'tbl_action' => 'செயல்',
        'btn_delete' => '🗑 நீக்கு',
        'msg_no_directives' => 'கட்டளைகள் எதுவும் காணப்படவில்லை',
        'msg_no_directives_sub' => 'தேர்ந்தெடுக்கப்பட்ட வகை அல்லது தேடலுடன் பொருந்தும் கட்டளைகள் எதுவும் இல்லை.',
        'btn_reset_filters' => 'வடிகட்டிகளை மீட்டமைக்கவும்',

        // Publish Directive Form Tab
        'pub_title' => 'புதிய திறைசேரி கட்டளையை வெளியிடுக',
        'pub_sub' => 'அதிகாரப்பூர்வ சுற்றறிக்கைகள், கையேடுகள் மற்றும் சட்டப்பூர்வ ஆவணங்களை வெளியிடுங்கள்',
        'btn_view_all_docs' => '📑 அனைத்து கட்டளைகளையும் பார்க்க',
        'panel_meta' => '📋 கட்டளை வகைப்பாடு & நோக்கம்',
        'lbl_ref_no' => 'குறிப்பு எண் *',
        'lbl_category' => 'கட்டளை வகை *',
        'lbl_title' => 'கட்டளை தலைப்பு *',
        'lbl_division' => 'திறைசேரி பிரிவு *',
        'lbl_issue_date' => 'வெளியீட்டு தேதி',
        'lbl_target_scope' => 'பொருந்தக்கூடிய பிரிவுகள் / இலக்கு நோக்கம்',
        'panel_attachment' => '📎 ஆவண இணைப்பு & உகப்பாக்கம்',
        'lbl_choose_file' => 'சுற்றறிக்கை / ஆவணத்தை இணைக்கவும் (PDF, DOCX, ZIP, JPG, PNG)',
        'lbl_gd_info' => 'Smart GD சுருக்கம்: கோப்பின் அளவை 98% வரை குறைக்க பதிவேற்றிய படங்கள் தானாகவே சுருக்கப்படும்.',
        'lbl_manual_type' => 'கோப்பு வகை (Fallback)',
        'lbl_manual_size' => 'கோப்பு அளவு (Fallback)',
        'btn_cancel' => 'ரத்து செய்',
        'btn_publish_submit' => '🚀 போர்ட்டலுக்கு கட்டளையை வெளியிடுக',

        // Announcements Tab
        'ann_title' => 'நேரடி அறிவிப்புகள் & விழிப்பூட்டல்கள்',
        'ann_sub' => 'இந்த உரை பொது போர்ட்டலின் மேல் பகுதியில் 3 மொழிகளில் நிகழ்நேரத்தில் இயங்கும்.',
        'btn_auto_translate' => 'அனைத்து மொழிகளுக்கும் தானாக மொழிபெயர்க்கவும்',
        'lbl_smart_single_lang' => 'ஸ்மார்ட் ஒற்றை மொழி உள்ளீடு & தானியங்கி மொழிபெயர்ப்பு',
        'lbl_smart_single_desc' => 'கீழே உள்ள ஏதேனும் ஒரு மொழியில் தட்டச்சு செய்யவும். அது தானாகவே மொழிபெயர்க்கப்படும்!',
        'lbl_ann_en' => 'English Announcement (ஆங்கிலம்)',
        'lbl_ann_si' => 'Sinhala Announcement (சிங்களம்)',
        'lbl_ann_ta' => 'Tamil Announcement (தமிழ்)',
        'btn_translate_from_en' => 'ஆங்கிலத்திலிருந்து மொழிபெயர்க்கவும்',
        'btn_translate_from_si' => 'சிங்களத்திலிருந்து மொழிபெயர்க்கவும்',
        'btn_translate_from_ta' => 'தமிழிலிருந்து மொழிபெயர்க்கவும்',
        'btn_save_publish_ticker' => 'சேமித்து முகப்பு பக்கத்தில் வெளியிடுக',

        // Citizen Inquiries Tab
        'inq_head_title' => 'பிரஜைகள் விசாரணைகள் & மனுக்கள்',
        'inq_head_sub' => 'பொது தொடர்பு போர்ட்டல் மூலம் பெறப்பட்ட விசாரணைகள் (MySQL: treasury_inquiries)',
        'tbl_status' => 'நிலை',
        'tbl_no_inquiries' => 'தற்போது தரவுத்தளத்தில் பிரஜைகள் விசாரணைகள் எதுவும் இல்லை.',

        // Treasury Divisions Tab
        'div_head_title' => 'மாகாண திறைசேரி பிரிவுகள்',
        'div_head_sub' => 'மாகாண நிதியை நிர்வகிக்கும் முக்கிய செயல்பாட்டுக் கிளைகள்',
        'btn_add_division' => '➕ புதிய பிரிவைச் சேர்க்கவும்',

        // Officer Profile & Security Tab
        'profile_head_title' => 'அதிகாரி சுயவிவரம் & பாதுகாப்பு',
        'profile_head_sub' => 'அடையாளம், தொடர்புத் தகவல் மற்றும் பாதுகாப்புச் சான்றுகளை நிர்வகிக்கவும்',
        'lbl_identity' => 'அதிகாரி அடையாளம் & சுயவிவரம்',
        'lbl_full_name' => 'முழுப் பெயர்',
        'lbl_username' => 'பயனர் பெயர்',
        'lbl_phone' => 'அதிகாரபூர்வ தொலைபேசி எண்',
        'lbl_email' => 'அதிகாரபூர்வ மின்னஞ்சல்',
        'lbl_change_photo' => 'புகைப்படத்தை மாற்றவும்',
        'lbl_remove_photo' => 'புகைப்படத்தை அகற்றவும்',
        'btn_save_profile' => 'சுயவிவர மாற்றங்களைச் சேமிக்கவும்',
        'lbl_account_security' => 'கணக்கு பாதுகாப்பு',
        'lbl_security_desc' => 'நிர்வாக வெளியீட்டு அனுமதிகளைப் பாதுகாக்க எழுத்துக்கள், எண்கள் மற்றும் குறியீடுகளுடன் வலுவான கடவுச்சொல்லைப் பயன்படுத்தவும்.',
        'lbl_curr_pass' => 'தற்போதைய கடவுச்சொல்',
        'lbl_new_pass' => 'புதிய கடவுச்சொல்',
        'lbl_conf_pass' => 'புதிய கடவுச்சொல்லை உறுதிப்படுத்தவும்',
        'btn_update_pass' => 'கடவுச்சொல்லைப் புதுப்பிக்கவும்',

        // Council Users Tab
        'users_head_title' => 'சபை பயனர்கள் & ஊழியர்கள்',
        'users_head_sub' => 'நிர்வாக ஊழியர் கணக்குகள் மற்றும் அணுகல் பாத்திரங்களை நிர்வகிக்கவும்',
        'btn_add_user' => '➕ புதிய பயனரைச் சேர்க்கவும்',

        // Toast Messages
        'toast_welcome_back' => 'மீண்டும் வருக, திறைசேரி கணினி நிர்வாகி!'
    ]
];

/**
 * Admin Translation Helper Function
 */
if (!function_exists('ta')) {
    function ta($key, $default = '') {
        $lang = $GLOBALS['admin_lang'] ?? 'en';
        if (!in_array($lang, ['en', 'si', 'ta'])) {
            $lang = 'en';
        }
        global $admin_i18n;
        return $admin_i18n[$lang][$key] ?? $admin_i18n['en'][$key] ?? ($default ?: $key);
    }
}
