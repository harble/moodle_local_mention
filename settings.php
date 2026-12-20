<?php
// This file is part of Moodle - http://moodle.org/

use context_system;

defined('MOODLE_INTERNAL') || die();

/**
 * 获取站点所有 Database 活动列表（用于自动内容审批配置项的下拉选项）
 *
 * @return array 以 data.id 为键、"课程名 / 活动名 (ID: x)" 为值的选项数组
 */
if (!function_exists('local_mention_get_database_activity_options')) {
function local_mention_get_database_activity_options(): array {
    global $DB;
    $options = [];
    $databases = $DB->get_records_sql(
        "SELECT d.id, d.name, c.fullname AS coursename
           FROM {data} d
           JOIN {course} c ON c.id = d.course
          ORDER BY c.fullname, d.name"
    );
    foreach ($databases as $db) {
        $displayname = $db->coursename . ' / ' . s($db->name) . ' (ID: ' . $db->id . ')';
        $options[$db->id] = $displayname;
    }
    return $options;
}
}

// Use the plugin's own capability so settings are visible to both super admins
// and system managers (Manager role), without requiring moodle/site:config.
if (has_capability('local/mention:manage', context_system::instance())) {
    // 将设置添加到"本地插件"分类下
    // 必须传入自定义权限作为第三个参数，否则 admin_settingpage 的 check_access()
    // 会默认检查 moodle/site:config，导致 Manager 角色在导航树中看不到此页面。
    $settings = new admin_settingpage('local_mention', get_string('pluginname', 'local_mention'), 'local/mention:manage');
    $ADMIN->add('localplugins', $settings);

    // 敏感词关键字配置
    // 每行一个关键字，不区分大小写
    $settings->add(new admin_setting_configtextarea(
        'local_mention/sensitive_keywords',
        get_string('sensitive_keywords', 'local_mention'),
        get_string('sensitive_keywords_desc', 'local_mention'),
        '',  // 默认值
        PARAM_RAW,
        '16',  // cols
        '15'   // rows（默认 8 行，调高到 15 行方便查看和编辑）
    ));

    // 兜底审核人配置
    // 当条目的 channels 无法匹配到任何审核人时，通知这些兜底接收人
    // 未配置（留空）则不发送通知
    $settings->add(new admin_setting_configtextarea(
        'local_mention/fallback_reviewers',
        get_string('fallback_reviewers', 'local_mention'),
        get_string('fallback_reviewers_desc', 'local_mention'),
        '',  // 默认值：空（未配置则不发通知）
        PARAM_RAW,
        '16',  // cols
        '5'    // rows
    ));

    // 自动内容审批配置
    // 选择需要自动内容审批的 Database 活动（多选）
    $settings->add(new admin_setting_configmultiselect(
        'local_mention/auto_approve_databases',
        get_string('auto_approve_databases', 'local_mention'),
        get_string('auto_approve_databases_desc', 'local_mention'),
        [],  // 默认值：空（不启用任何活动）
        local_mention_get_database_activity_options()
    ));

    // 审核提醒间隔
    // 配置审核人收到周期性催办提醒的间隔时间
    $settings->add(new admin_setting_configduration(
        'local_mention/reminder_interval',
        get_string('reminder_interval', 'local_mention'),
        get_string('reminder_interval_desc', 'local_mention'),
        7 * DAYSECS,  // 默认值：7天
        1  // 显示单位选项（1=天、小时、分钟）
    ));

    // 最大审核提醒次数
    // 单个待审核条目最多发送的通知次数（含初始通知）
    $settings->add(new admin_setting_configtext(
        'local_mention/max_notifications',
        get_string('max_notifications', 'local_mention'),
        get_string('max_notifications_desc', 'local_mention'),
        4,  // 默认值：4次
        PARAM_INT,  // 参数类型：整数
        2  // 文本框宽度（字符数）
    ));

    // =========================================================================
    // TinyMCE 图片压缩设置
    // =========================================================================

    // 启用/禁用图片压缩
    $settings->add(new admin_setting_configcheckbox(
        'local_mention/enableimagecompress',
        get_string('enableimagecompress', 'local_mention'),
        get_string('enableimagecompress_desc', 'local_mention'),
        1  // 默认启用
    ));

    // 图片最大宽度（像素）
    $settings->add(new admin_setting_configtext(
        'local_mention/imagemaxwidth',
        get_string('imagemaxwidth', 'local_mention'),
        get_string('imagemaxwidth_desc', 'local_mention'),
        1080,   // 默认值
        PARAM_INT
    ));

    // 图片压缩质量
    $settings->add(new admin_setting_configtext(
        'local_mention/imagequality',
        get_string('imagequality', 'local_mention'),
        get_string('imagequality_desc', 'local_mention'),
        0.82,   // 默认值
        PARAM_FLOAT
    ));

    // CDN 域名白名单（每行一个域名）
    // 属于这些域名的外部图片跳过本地化处理，保留远程引用
    $settings->add(new admin_setting_configtextarea(
        'local_mention/cdn_domains',
        get_string('cdn_domains', 'local_mention'),
        get_string('cdn_domains_desc', 'local_mention'),
        '',  // 默认值：空（不设置 CDN 白名单）
        PARAM_RAW,
        '30',  // cols
        '6'    // rows
    ));

    // =========================================================================
    // 其它 hook 功能开关
    // =========================================================================

    // 启用/禁用 Database 条目标签过滤
    // 根据用户是否拥有 mod/data:approve 权限，过滤标签候选项（隐藏/只显示含 "draft" 的标签）
    $settings->add(new admin_setting_configcheckbox(
        'local_mention/enabletagfilter',
        get_string('enabletagfilter', 'local_mention'),
        get_string('enabletagfilter_desc', 'local_mention'),
        1  // 默认启用
    ));

    // 启用/禁用评分标签文本替换
    $settings->add(new admin_setting_configcheckbox(
        'local_mention/enableratinglabel',
        get_string('enableratinglabel', 'local_mention'),
        get_string('enableratinglabel_desc', 'local_mention'),
        1  // 默认启用
    ));

    // 评分标签中文替换文字
    $settings->add(new admin_setting_configtext(
        'local_mention/ratingchineselabel',
        get_string('ratingchineselabel', 'local_mention'),
        get_string('ratingchineselabel_desc', 'local_mention'),
        '我来评分：',  // 默认值
        PARAM_TEXT
    ));

    // 评分标签英文替换文字
    $settings->add(new admin_setting_configtext(
        'local_mention/ratingenglishlabel',
        get_string('ratingenglishlabel', 'local_mention'),
        get_string('ratingenglishlabel_desc', 'local_mention'),
        'Rating:',  // 默认值
        PARAM_TEXT
    ));

    // 启用/禁用 TinyMCE 图片"仅用于装饰"默认勾选
    $settings->add(new admin_setting_configcheckbox(
        'local_mention/enabledecorative',
        get_string('enabledecorative', 'local_mention'),
        get_string('enabledecorative_desc', 'local_mention'),
        1  // 默认启用
    ));

    // 启用/禁用隐藏课程评分组件
    $settings->add(new admin_setting_configcheckbox(
        'local_mention/enablehiderating',
        get_string('enablehiderating', 'local_mention'),
        get_string('enablehiderating_desc', 'local_mention'),
        1  // 默认启用
    ));

    // 启用/禁用"愿心加油站"section 显示控制
    $settings->add(new admin_setting_configcheckbox(
        'local_mention/enablesectiondisplay',
        get_string('enablesectiondisplay', 'local_mention'),
        get_string('enablesectiondisplay_desc', 'local_mention'),
        1  // 默认启用
    ));

    // 匹配的 section 名称（用作显示控制的匹配条件）
    $settings->add(new admin_setting_configtext(
        'local_mention/sectiondisplayname',
        get_string('sectiondisplayname', 'local_mention'),
        get_string('sectiondisplayname_desc', 'local_mention'),
        '愿心加油站',  // 默认值
        PARAM_TEXT
    ));

    // 匹配 section 的显示模式
    $settings->add(new admin_setting_configselect(
        'local_mention/sectiondisplaymode',
        get_string('sectiondisplaymode', 'local_mention'),
        get_string('sectiondisplaymode_desc', 'local_mention'),
        'fold',  // 默认值：折叠显示
        [
            'fold' => get_string('sectiondisplaymode_fold', 'local_mention'),
            'hide' => get_string('sectiondisplaymode_hide', 'local_mention'),
        ]
    ));

    // =========================================================================
    // 浏览计数设置
    // =========================================================================

    // Database → vitrinadb 块实例映射配置
    // 删除 Database 条目确认后跳转到 vitrinadb 目录页时，用于确定目标块实例。
    // 每行格式：数据库ID:块实例ID（如 81:12），支持 # 注释行。
    // 配置了映射时优先使用映射值；未配置的数据库自动通过 vitrinadb 块的
    // sourcecourse 规则反查。
    $settings->add(new admin_setting_configtextarea(
        'local_mention/vitrinadb_instance_map',
        get_string('vitrinadb_instance_map', 'local_mention'),
        get_string('vitrinadb_instance_map_desc', 'local_mention'),
        '',  // 默认值：空（全部走自动反查）
        PARAM_RAW,
        '30',  // cols
        '6'    // rows
    ));

    // 启用/禁用 Database 条目浏览计数
    // 在原生 Database 单条查看页面记录聚合浏览计数
    $settings->add(new admin_setting_configcheckbox(
        'local_mention/enablerecordview',
        get_string('enablerecordview', 'local_mention'),
        get_string('enablerecordview_desc', 'local_mention'),
        1  // 默认启用
    ));

    // 启用/禁用显示条目浏览计数
    // 在原生 Database 单条查看页面显示聚合浏览计数
    $settings->add(new admin_setting_configcheckbox(
        'local_mention/enablerecordviewdisplay',
        get_string('enablerecordviewdisplay', 'local_mention'),
        get_string('enablerecordviewdisplay_desc', 'local_mention'),
        1  // 默认启用
    ));

    // 浏览计数徽章插入位置
    // 指定计数徽章插入到哪一个元素之后（CSS 选择器），留空则插入到记录容器顶部
    $settings->add(new admin_setting_configtext(
        'local_mention/entryviewcounttarget',
        get_string('entryviewcounttarget', 'local_mention'),
        get_string('entryviewcounttarget_desc', 'local_mention'),
        '',  // 默认空，插入到容器顶部
        PARAM_RAW,
        60  // 输入框宽度
    ));

    // 独立条目视图时间格式
    // 修改独立条目视图中 ##timeadded## / ##timemodified## 时间的显示格式，留空则保持默认
    $settings->add(new admin_setting_configtext(
        'local_mention/entryviewdateformat',
        get_string('entryviewdateformat', 'local_mention'),
        get_string('entryviewdateformat_desc', 'local_mention'),
        '%Y/%m/%d %H:%M',  // 默认格式，如 2026/09/30 14:30
        PARAM_RAW,
        40  // 输入框宽度
    ));

    // 浏览去重窗口
    // 同一用户在同一时间窗口内多次查看同一条目只计数一次
    $settings->add(new admin_setting_configduration(
        'local_mention/viewdedupwindow',
        get_string('viewdedupwindow', 'local_mention'),
        get_string('viewdedupwindow_desc', 'local_mention'),
        300,  // 默认值：5分钟
        1  // 显示单位选项（1=天、小时、分钟）
    ));

    // 通知处理任务执行间隔
    // 控制 queue_processor 定时任务实际处理通知的频率（节流）
    $settings->add(new admin_setting_configduration(
        'local_mention/queue_process_interval',
        get_string('queue_process_interval', 'local_mention'),
        get_string('queue_process_interval_desc', 'local_mention'),
        600,  // 默认值：10分钟
        1  // 显示单位选项
    ));

    // 专家可编辑字段
    // 当非作者、非管理员用户（专家）编辑 Database 条目时，仅允许其修改勾选的字段
    $fieldoptions = [
        'subject' => get_string('field_subject', 'local_mention'),
        'description' => get_string('field_description', 'local_mention'),
        'cover_page' => get_string('field_cover_page', 'local_mention'),
        'share_file' => get_string('field_share_file', 'local_mention'),
        'channels' => get_string('field_channels', 'local_mention'),
        'code' => get_string('field_code', 'local_mention'),
    ];
    $settings->add(new admin_setting_configmultiselect(
        'local_mention/expert_editable_fields',
        get_string('expert_editable_fields', 'local_mention'),
        get_string('expert_editable_fields_desc', 'local_mention'),
        [],  // 默认值：空（专家不可修改任何字段）
        $fieldoptions
    ));

    // 批准/撤销批准菜单的审核人过滤。
    $settings->add(new admin_setting_configcheckbox(
        'local_mention/enableapprovalfilter',
        get_string('enable_approval_filter', 'local_mention'),
        get_string('enable_approval_filter_desc', 'local_mention'),
        1  // 默认启用
    ));

    // 仅赋予审核权限：对未列入自动审批的 Database 活动，隐藏相关人员的编辑/删除菜单。
    // 除超管/系统管理员以及创建人本人外，所有相关人员均不得对条目进行编辑或删除操作。
    $settings->add(new admin_setting_configcheckbox(
        'local_mention/enablereviewonly',
        get_string('enable_review_only', 'local_mention'),
        get_string('enable_review_only_desc', 'local_mention'),
        0  // 默认关闭
    ));

    // 课程管理页缺省分类跳转。
    // 当用户只对某个子分类有管理角色时，访问 /course/management.php 直接进入
    // 该用户可管理的第一个分类，否则 core 会默认跳到第一个顶级子分类。
    $settings->add(new admin_setting_configcheckbox(
        'local_mention/enablecategorydefault',
        get_string('enable_category_default', 'local_mention'),
        get_string('enable_category_default_desc', 'local_mention'),
        1  // 默认启用
    ));

    // 启用/禁用页面元素隐藏功能
    $settings->add(new admin_setting_configcheckbox(
        'local_mention/enableelementhider',
        get_string('enable_element_hider', 'local_mention'),
        get_string('enable_element_hider_desc', 'local_mention'),
        0  // 默认禁用
    ));

    // 页面元素隐藏规则
    // 每行一条规则，格式：角色列表 | CSS选择器 | 备注
    $settings->add(new admin_setting_configtextarea(
        'local_mention/element_hider_rules',
        get_string('element_hider_rules', 'local_mention'),
        get_string('element_hider_rules_desc', 'local_mention'),
        '',  // 默认值：空（不隐藏任何元素）
        PARAM_RAW,
        '60',  // cols
        '15'   // rows
    ));

    // 课程摘要自动注入开关
    $settings->add(new admin_setting_configcheckbox(
        'local_mention/enablecoursesummary',
        get_string('enable_course_summary', 'local_mention'),
        get_string('enable_course_summary_desc', 'local_mention'),
        1  // 默认启用
    ));

    // 批量添加评论版块：默认排除课程ID列表
    // 逗号分隔；在批量添加页执行时会把最新使用的列表同时写回此配置，
    // 因此这里也被视为"最后使用的排除列表"。
    $settings->add(new admin_setting_configtext(
        'local_mention/comments_exclude',
        get_string('comments_exclude', 'local_mention'),
        get_string('comments_exclude_desc', 'local_mention'),
        '33,35,36,654',  // 默认值：内置缺省
        PARAM_RAW,
        30  // 输入框宽度
    ));

    // 批量给课程添加评论版块的管理页面入口
    $ADMIN->add('localplugins', new admin_externalpage(
        'local_mention_addcommentsblock',
        get_string('add_comments_block', 'local_mention'),
        new moodle_url('/local/mention/add_comments_block.php')
    ));

    // 在设置页中提供一个直接跳转到批量添加评论版块页的链接
    $settings->add(new admin_setting_heading(
        'local_mention/addcommentsblocklink',
        get_string('add_comments_block', 'local_mention'),
        html_writer::link(
            new moodle_url('/local/mention/add_comments_block.php'),
            get_string('add_comments_block', 'local_mention'),
            ['class' => 'btn btn-primary btn-sm mt-2']
        )
    ));

    // 存量条目外部图片本地化补扫的管理页面入口
    // 页面本身不下载图片，只扫描候选条目并按批入队 adhoc 任务
    // （local_mention\task\sync_external_images），由 cron 分批执行本地化
    // 显式传入 local/mention:manage：与设置页一致的可见性权限，
    // 否则默认将退回 moodle/site:config，Manager 角色会"看到链接但无权限访问"
    $ADMIN->add('localplugins', new admin_externalpage(
        'local_mention_syncextimages',
        get_string('sync_external_images', 'local_mention'),
        new moodle_url('/local/mention/sync_external_images.php'),
        'local/mention:manage'
    ));

    // 在设置页中提供一个直接跳转到图片本地化补扫页的链接
    $settings->add(new admin_setting_heading(
        'local_mention/syncextimageslink',
        get_string('sync_external_images', 'local_mention'),
        html_writer::link(
            new moodle_url('/local/mention/sync_external_images.php'),
            get_string('sync_external_images', 'local_mention'),
            ['class' => 'btn btn-primary btn-sm mt-2']
        )
    ));

    // Database 文本域字段中的安全 iframe 白名单域名
    // 每行一个域名；该列表内的 iframe 在保存时会被保留而不会被清洗移除。
    // 留空表示不启用白名单保护（保持默认行为：所有 iframe 都会被移除）。
    $settings->add(new admin_setting_configtextarea(
        'local_mention/safe_iframe_domains',
        get_string('safe_iframe_domains', 'local_mention'),
        get_string('safe_iframe_domains_desc', 'local_mention'),
        '',  // 默认值：空（不启用保护）
        PARAM_RAW,
        '60',  // cols
        '10'   // rows
    ));

    // Database "multi-select menu" (multimenu) 字段的多选数量限制。
    // 方案 A：纯前端限制，不修改任何 core 文件。
    // 启用后才能对匹配规则的字段实施"最多可选 N 项"约束。
    $settings->add(new admin_setting_configcheckbox(
        'local_mention/enablemm_limit',
        get_string('mm_limit_enable', 'local_mention'),
        get_string('mm_limit_enable_desc', 'local_mention'),
        1  // 默认启用
    ));

    // 多选限制规则：每行一条 "字段描述:最大数量"。
    // 例如 channels:3 表示对描述为 channels 的字段限制最多选 3 项。
    $settings->add(new admin_setting_configtextarea(
        'local_mention/mm_limit_rules',
        get_string('mm_limit_rules', 'local_mention'),
        get_string('mm_limit_rules_desc', 'local_mention'),
        'channels:3',  // 默认值：channels 字段最多选 3 项
        PARAM_RAW,
        '60',  // cols
        '6'    // rows
    ));

    // 链接卡片预览开关。
    // 在 Database 单条记录视图中，将独占一行的独立链接渲染为
    // "左图右文"的富媒体卡片（默认启用）。
    $settings->add(new admin_setting_configcheckbox(
        'local_mention/enablelinkcard',
        get_string('linkcard_enable', 'local_mention'),
        get_string('linkcard_enable_desc', 'local_mention'),
        1  // 默认启用
    ));
}