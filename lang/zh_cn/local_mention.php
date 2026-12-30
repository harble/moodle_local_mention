<?php
// This file is part of Moodle - http://moodle.org/

$string['pluginname'] = '分享服务';
$string['savedraft'] = '保存草稿';
$string['publish'] = '发布';

// 置顶/精选 checkbox 的文案与标签（全局用方括号，频道用圆括号）。
$string['pinlabel_global'] = '置顶(全局)';
$string['primelabel_global'] = '精选(全局)';
$string['pinlabel_channel'] = '置顶(频道)';
$string['primelabel_channel'] = '精选(频道)';
$string['pintag_global'] = '置顶[PIN]';
$string['primetag_global'] = '精选[PRIME]';
$string['pintag_channel'] = '置顶(pin)';
$string['primetag_channel'] = '精选(prime)';
$string['privacy:metadata'] = 'local_mention 插件会存储提及通知。';
$string['messageprovider:mentions'] = '提及通知';
$string['mentionnotificationsubject'] = '{$a->author} 提及了你：{$a->item}';
$string['mentionnotificationdefaultitem'] = '一条帖子';
$string['mentionnotificationfullmessage'] = '{$a->author} 在 {$a->item} 中提及了你。打开：{$a->url}';
$string['mentionnotificationfullmessagehtml'] = '{$a->author} 在 {$a->link} 中提及了你。';
$string['mentionnotificationsmall'] = '{$a} 提及了你';
$string['unresolvedmentionsconfirmtitle'] = '检测到以下@提及无法识别为有效提及';
$string['unresolvedmentionsconfirmbody'] = '{$a}\n\n选择“确定”：返回编辑器，重新从下拉列表选择提及。\n选择“取消”：忽略这些@，继续提交。';
$string['unresolvedmentionsconfirmmoresuffix'] = ' 等另外 {$a} 个';
$string['datareviewsubject'] = '{$a->dataname}待审核：{$a->submitter} 提交了新内容';
$string['datareviewcontent'] = '用户 {$a->submitter} 在{$a->dataname}中提交了待审核的内容，请查看：{$a->url}';
$string['datareviewremindersubject'] = '{$a->dataname}待审核第{$a->seq}次提醒';
$string['datareviewremindercontent'] = '【第{$a->seq}次提醒】用户 {$a->submitter} 在{$a->dataname}中提交的内容已待审核 {$a->elapseddays} 天，请尽快处理：{$a->url}';
$string['sensitive_keywords'] = '敏感词关键字';
$string['sensitive_keywords_desc'] = '每行输入一个敏感词，不区分大小写。当 Database 活动条目内容包含设置的敏感词时，审核通知中会自动附加敏感词警告提示。';
$string['sensitive_warning'] = "\n\n" . '⚠️ 请留意！条目中包含敏感词：{$a}';
$string['fallback_reviewers'] = '兜底审核人';
$string['fallback_reviewers_desc'] = '当 Database 活动条目的 channels 无法匹配到任何审核人时，通知这些兜底接收人。支持用户ID或用户名，可使用换行、逗号、分号或空格分隔。留空则不发通知。';
$string['auto_approve_databases'] = '自动内容审批';
$string['auto_approve_databases_desc'] = '选择需要自动内容审批的 Database 活动（可多选）。当选中活动的条目内容不包含敏感词时，系统会自动完成审核，无需人工介入。';
$string['reminder_interval'] = '审核提醒间隔';
$string['reminder_interval_desc'] = '周期性审核提醒的间隔时间。默认：7 天。';
$string['max_notifications'] = '最大审核提醒次数';
$string['max_notifications_desc'] = '单个待审核条目最多发送的通知次数（含初始通知）。默认：4 次。';
$string['mention:manage'] = '管理提及服务设置';

// TinyMCE 图片压缩设置
$string['enableimagecompress'] = '启用图片压缩';
$string['enableimagecompress_desc'] = '在 TinyMCE 编辑器中上传、拖拽或粘贴图片时，自动在前端压缩图片，减少上传文件大小。';
$string['imagemaxwidth'] = '图片最大宽度';
$string['imagemaxwidth_desc'] = '超过此宽度的图片将被按比例缩小。默认值：1080 像素。';
$string['imagequality'] = '图片压缩质量';
$string['imagequality_desc'] = 'JPEG/WebP 压缩质量（0.0 到 1.0）。值越高质量越好但文件越大。PNG 不受此设置影响。默认值：0.82。';
$string['cdn_domains'] = 'CDN 域名（白名单）';
$string['cdn_domains_desc'] = '位于这些域名下的图片将保留远程引用，不进行本地化下载。每行填写一个域名，例如 cdn.example.com。留空表示所有外部图片都进行本地化。';
$string['enabletagfilter'] = '启用 Database 标签过滤';
$string['enabletagfilter_desc'] = '在 Database 活动新增/编辑条目页面，根据是否拥有 mod/data:approve 权限过滤标签候选项（显示/隐藏包含 "draft" 的标签）。';
$string['enableratinglabel'] = '启用评分标签文本替换';
$string['enableratinglabel_desc'] = '在 Database 记录查看页面，将评分汇总标签替换为配置的文字。';
$string['ratingchineselabel'] = '中文评分标签文字';
$string['ratingchineselabel_desc'] = '中文环境下使用的评分标签替换文字。默认值：我来评分：';
$string['ratingenglishlabel'] = '英文评分标签文字';
$string['ratingenglishlabel_desc'] = '非中文环境下使用的评分标签替换文字。默认值：Rating:';
$string['enabledecorative'] = '启用"仅用于装饰"图片默认勾选';
$string['enabledecorative_desc'] = '在 TinyMCE 图片对话框中自动勾选"此图像仅用于装饰"复选框，使插入图片时无需填写替代文本（Alt text）。';
$string['enablehiderating'] = '启用隐藏课程评分组件';
$string['enablehiderating_desc'] = '在恰好包含一个 Database 活动的课程上隐藏 tool_courserating 评分组件。';
$string['enablesectiondisplay'] = '启用 section 显示控制';
$string['enablesectiondisplay_desc'] = '控制课程中第一个名称为配置值的 section 的显示方式，可折叠显示（按用户记住）或完全隐藏。';
$string['sectiondisplayname'] = 'section 名称';
$string['sectiondisplayname_desc'] = '要控制的课程中第一个 section 的名称。默认值：愿心加油站';
$string['sectiondisplaymode'] = 'section 显示模式';
$string['sectiondisplaymode_desc'] = '在课程页面如何显示匹配的 section。';
$string['sectiondisplaymode_fold'] = '折叠显示（记住）';
$string['sectiondisplaymode_hide'] = '不显示';

// 浏览计数设置
$string['enablerecordview'] = '启用 Database 条目浏览计数';
$string['enablerecordview_desc'] = '在原生 Database 单条查看页面上记录聚合浏览计数。';
$string['viewdedupwindow'] = '浏览去重窗口';
$string['viewdedupwindow_desc'] = '同一用户在此时间窗口内重复查看同一条目只计数一次。默认：5 分钟。';
$string['queue_process_interval'] = '通知处理任务的执行间隔';
$string['queue_process_interval_desc'] = '控制通知队列处理任务实际发送通知的频率。默认：10 分钟。调低可加快通知发送，但会增大服务器负载。';
$string['expert_editable_fields'] = '专家允许编辑的字段';
$string['expert_editable_fields_desc'] = '当非作者且非系统管理员的用户（专家）编辑 Database 条目时，仅允许其修改此处勾选的字段，其余字段将被禁用为只读。字段与输入项的 title 对应。';
$string['field_subject'] = '主题';
$string['field_description'] = '描述';
$string['field_cover_page'] = '封面图';
$string['field_share_file'] = '上传内容';
$string['field_channels'] = '频道类别';
$string['field_code'] = '代码';
$string['enablerecordviewdisplay'] = '显示条目浏览计数';
$string['enablerecordviewdisplay_desc'] = '在原生 Database 单条查看页面上显示聚合浏览计数。';
$string['viewcount'] = '{$a} 次浏览';
$string['entryviewcounttarget'] = '浏览计数插入位置（CSS 选择器）';
$string['entryviewcounttarget_desc'] = '指定浏览计数徽章插入到哪个元素之后（例如，包含"最后编辑: ##timemodified##"的那一行）。留空则插入到记录容器顶部。';
$string['entryviewdateformat'] = '条目视图时间格式';
$string['entryviewdateformat_desc'] = '原生 Database 单条查看页面上 ##timeadded## / ##timemodified## 时间标签使用的 PHP strftime 格式。留空则保持默认。示例：%Y/%m/%d %H:%M 会显示为 2026/09/30 14:30。';

// vitrinadb 目录页跳转相关设置。
$string['vitrinadb_instance_map'] = 'Database 到 vitrinadb 块实例的映射';
$string['vitrinadb_instance_map_desc'] = '删除 Database 条目并跳转到 vitrinadb 目录页时，按此映射确定目标块实例。每行一条，格式为 数据库ID:块实例ID（例如 81:12），以 # 开头的行视为注释。已配置映射的活动使用配置值；未配置的活动自动反查 vitrinadb 块的 sourcecourse 规则。留空则全部使用自动反查。';

// 审批菜单过滤。
$string['enable_approval_filter'] = '按审核人隐藏批准/撤销批准菜单';
$string['enable_approval_filter_desc'] = '在 Database 活动查看页面上，仅当当前用户是该条目的审核人（或被配置为兜底审核人）时，才对其显示"批准/撤销批准"菜单项。系统管理员始终拥有审批权。';

// 仅赋予审核权限：隐藏相关人员对未自动审批活动的编辑/删除菜单。
$string['enable_review_only'] = '仅赋予审核权限：隐藏未自动审批活动的人员编辑/删除菜单';
$string['enable_review_only_desc'] = '启用后，对于未列入"自动内容审批"配置中的 Database 活动，除系统管理员（超管或系统级管理员/经理）以及创建人本人外，所有相关人员在该活动条目的查看菜单中均不再显示"编辑"和"删除"菜单项，仅保留审批/驳回（及符合条件时的打分等）操作。';

// 课程管理页缺省分类跳转。
$string['enable_category_default'] = '课程管理页缺省进入用户可管理的分类';
$string['enable_category_default_desc'] = '当用户只对某个子分类拥有课程管理角色时，访问 /course/management.php（未指定 categoryid）会直接重定向到该用户可管理的第一个分类。系统管理员仍按 core 默认行为进入第一个顶级子分类。';

// 驳回功能。
$string['reject'] = '驳回';
$string['reject_dialogtitle'] = '驳回条目';
$string['reject_reasonlabel'] = '驳回理由';
$string['reject_reasonplaceholder'] = '请输入驳回理由…';
$string['reject_history'] = '历史驳回理由';
$string['reject_submit'] = '确认驳回并通知作者';
$string['reject_cancel'] = '取消';
$string['reject_success'] = '已驳回该条目并通知作者。';
$string['reject_failed'] = '驳回失败：{$a}';
$string['reject_loadfailed'] = '加载历史驳回理由失败';
$string['reject_norecord'] = '未找到该条目。';
$string['reject_nopermission'] = '您没有权限驳回该条目。';
$string['reject_noreason'] = '请填写驳回理由。';
$string['reject_subject'] = '您在[{$a->dataname}]分享的条目已被驳回，请及时修改';
$string['reject_content'] = '<p>您在「{$a->dataname}」分享的条目已被驳回。请根据以下理由修改后重新提交</p><p>条目主题：{$a->subject}</p><p>驳回理由：</p><blockquote>{$a->reason}</blockquote><p><a href="{$a->url}">查看条目</a></p>';

// 页面元素隐藏功能
$string['enable_element_hider'] = '启用按角色隐藏页面元素';
$string['enable_element_hider_desc'] = '开启后根据下方规则，在页面上隐藏指定的元素。';
$string['element_hider_rules'] = '页面元素隐藏规则';
$string['element_hider_rules_desc'] = '每行一条规则，格式：角色列表 | CSS选择器 | 备注<br>角色列表：填写角色的"自定义角色全称"，多个角色用英文或中文逗号分隔。留空或填写 ALL（不区分大小写）表示对所有用户生效（超级管理员除外）。<br>匹配规则：按角色层级比较。仅当用户全局最高角色层级（由该用户在任意上下文持有的全部角色计算）不高于规则角色列表中的最高层级时，规则才生效。例如管理员仅在某门课程中同时拥有学生身份，其全局层级仍是管理员，不会被学生级别规则隐藏。<br>超级管理员始终豁免所有规则（包括 ALL）。未内置层级的自定义角色默认按"课程编辑教师"层级处理。<br>CSS选择器：要隐藏的元素选择器，例如 .block_xxx 或 #some-id。<br>备注：仅用于备注说明，不参与隐藏逻辑。<br>示例：<pre>审核员,达人 | .block_vitrina | 首页侧栏<br> | .block_totop | 所有人隐藏<br>ALL | #footer | 全局隐藏</pre>';

// 课程摘要自动注入。
$string['coursesummary'] = '课程描述';
$string['enable_course_summary'] = '在课程页面显示课程描述';
$string['enable_course_summary_desc'] = '启用后，将自动把课程描述（摘要）注入到每个不在课程页展示描述的课程页面中。当描述内容为空时不显示任何内容。';

// 批量添加评论版块页面。
$string['add_comments_block'] = '批量添加评论版块';
$string['add_comments_block_desc'] = '为课程批量添加"评论"版块。课程id留空表示处理所有课程，或填写单个课程id先做测试。';
$string['comments_block_page_note'] = '写操作受 sesskey 保护，且仅站点管理员可访问本页面。';
$string['comments_block_course'] = '课程ID（支持逗号分隔多个）';
$string['comments_block_region'] = '版块区域';
$string['comments_block_weight'] = '版块权重';
$string['comments_block_exclude'] = '排除课程ID';
$string['comments_exclude'] = '评论版块默认排除课程ID';
$string['comments_exclude_desc'] = '逗号分隔的课程ID列表，批量添加"评论"版块时这些课程会被跳过。在批量添加页执行时，最后使用的排除列表会自动写回此配置（默认 33,35,36,654）。';
$string['comments_block_pattern'] = '页面类型匹配';
$string['comments_block_preview'] = '预览完成：将新增 {$a->added} 个，已存在跳过 {$a->skipped} 个，Showcase 跳过 {$a->showcase} 个，排除课程 {$a->excluded} 个，共扫描 {$a->total} 门课程。';
$string['comments_block_done'] = '完成：新增 {$a->added} 个，已存在跳过 {$a->skipped} 个，Showcase 跳过 {$a->showcase} 个，排除课程 {$a->excluded} 个，共扫描 {$a->total} 门课程。';
$string['comments_block_back'] = '返回';
$string['comments_block_added'] = '已为课程 {$a} 添加评论版块。';
$string['comments_block_skipped'] = '跳过课程 {$a}（已有评论版块）。';
$string['comments_block_skipped_showcase'] = '跳过课程 {$a}（页面已有 Showcase 版块）。';
$string['comments_block_skipped_excluded'] = '跳过课程 {$a}（在排除列表中）。';
$string['comments_block_dryrun'] = '［试运行］将为课程 {$a} 添加评论版块。';
$string['comments_block_missing'] = '未安装"评论"版块插件。';
$string['comments_block_disabled'] = '"评论"版块插件当前被禁用，请先在站点管理 → 插件 → 版块中启用。';
$string['course_not_found'] = '课程ID "{$a}" 不存在。';
$string['sitehome_not_course'] = '站点首页不是真实课程，已跳过。';
$string['invalidaction'] = '未知操作。';

// 存量 Database 条目外部图片本地化补扫。
$string['sync_external_images'] = '存量图片本地化补扫';
$string['sync_external_images_desc'] = '扫描已有 Database 条目，找出正文中仍引用外部图片的条目。点击「开始补扫」后，系统会按批创建后台 adhoc 任务，将这些图片下载到本站并替换为 @@PLUGINFILE@@ 本地引用，这样即使原外链失效图片也能正常显示。';
$string['sync_external_images_database'] = 'Database 活动ID（可选，支持逗号分隔）';
$string['sync_external_images_batchsize'] = '每批条目数';
$string['sync_external_images_batchsize_desc'] = '每个后台任务处理的条目数量。默认：100。';
$string['sync_external_images_recordlimit'] = '单次点击最多条数（0 = 全部）';
$string['sync_external_images_page_note'] = '本页面本身不会下载任何图片。入队操作受会话校验（sesskey）保护，仅站点管理员可访问。';
$string['sync_external_images_open'] = '打开补扫页面';
$string['sync_external_images_preview'] = '预览完成：共发现 {$a->total} 条包含 img 标签的候选条目。是否确为外链、是否需要下载，仍由每个后台任务内独立的幂等检测决定。';
$string['sync_external_images_empty'] = '没有发现符合条件的条目，无需处理。';
$string['sync_external_images_queued'] = '完成：共 {$a->total} 条候选，创建了 {$a->queued} 个补扫任务，覆盖 {$a->covered} 条条目，将由 cron 在后台分批执行。';
$string['sync_external_images_remaining'] = '还有 {$a->remaining} 条未被本次入队（超过单次条数上限），可再次点击「开始补扫」继续处理。';
$string['sync_external_images_back'] = '返回';
$string['sync_external_images_pending'] = '已有 {$a->count} 个补扫任务在队列中等待执行，建议等它们完成后再继续入队，避免一次性堆积过多任务。';
$string['sync_external_images_help_title'] = '操作说明';
$string['sync_external_images_help_1'] = '本页面只负责扫描和入队，真正的图片下载在后台 adhoc 任务中由 cron 分批执行，量大也不会造成浏览器超时。';
$string['sync_external_images_help_2'] = 'Database 活动ID：留空表示扫描所有活动；填写一个或多个ID（逗号或空格分隔）则只补扫这些活动（建议先用单个活动测试）。';
$string['sync_external_images_help_3'] = '补扫复用的与保存条目时完全相同的本地化逻辑：本地 @@PLUGINFILE@@ 图片、本站域名图片、以及 CDN 白名单域名图片都会被跳过；下载后的图片存放在条目原始上下文（filearea）中。';
$string['sync_external_images_help_4'] = '建议先点「统计」查看候选条目数量，确认无误后再点「开始补扫」入队。每次本地化都是幂等的，重复点击不会造成重复下载。';
$string['sync_external_images_rid'] = '条目ID（rid，可选，支持逗号分隔）';
$string['sync_external_images_preview_shown'] = '共 {$a->total} 条候选，此处仅列出前 {$a->shown} 条的图片引用。';
$string['sync_external_images_img_record'] = '条目ID';
$string['sync_external_images_group_tolocalize'] = '待本地化的图片（{$a->count}）';
$string['sync_external_images_group_skipped'] = '跳过的图片（{$a->count}）';
$string['sync_external_images_img_field'] = '字段';
$string['sync_external_images_img_url'] = '图片地址';
$string['sync_external_images_img_status'] = '状态';
$string['sync_external_images_status_pluginfile'] = '本地引用（@@PLUGINFILE@@，跳过）';
$string['sync_external_images_status_site'] = '本站域名（跳过）';
$string['sync_external_images_status_cdn'] = 'CDN 白名单（跳过）';
$string['sync_external_images_status_other'] = '非 http(s) 协议（跳过）';
$string['sync_external_images_status_external'] = '外部链接（待本地化）';
$string['comments_block_help_title'] = '操作说明';
$string['comments_block_help_1'] = '打开本页面本身不会执行任何批量操作，只有点击下方按钮才会触发。';
$string['comments_block_help_2'] = '课程ID：留空表示处理所有课程，填写一个或多个课程ID（用逗号或空格分隔，如 5,9,12）则只处理这些课程（建议先小范围测试）。';
$string['comments_block_help_3'] = '排除课程ID：逗号分隔的课程ID列表，这些课程永远不会被处理（默认 33,35,36,654）。页面已含 Showcase 版块的课程也会自动跳过。';
$string['comments_block_help_4'] = '建议先点「预览」查看将影响的课程范围，确认无误后再点「执行」真正写入版块。';
$string['comments_block_help_5'] = '所有写操作均受会话校验（sesskey）保护，且仅站点管理员可执行。';
$string['safe_iframe_domains'] = 'Database 文本域字段的安全 iframe 白名单域名';
$string['safe_iframe_domains_desc'] = '每行填写一个视频/嵌入平台域名，例如：www.youtube.com、player.bilibili.com、player.vimeo.com。Database 的"文本域"字段在保存内容时，只有 src 域名命中该白名单的 iframe 标签才会被保留；未命中的 iframe 仍会被默认清洗逻辑移除。留空则不启用保护（所有 iframe 都会被移除）。该机制已同时考虑存储型 XSS 风险：仅放行白名单域，且其他危险内容仍按 PARAM_CLEAN 清洗。';
$string['mm_limit_enable'] = '启用 Database 多选列表字段数量限制';
$string['mm_limit_enable_desc'] = '启用后将对下方规则中匹配的"多选列表"字段实施"最多可选 N 项"的前端限制（用户继续选择超出上限的选项会被自动撤销并提示）。';
$string['mm_limit_rules'] = '多选字段限制规则（每行：字段描述:最大数量）';
$string['mm_limit_rules_desc'] = '每行一条规则，格式为"字段描述:最大数量"，例如 channels:3 表示对描述为 channels 的字段限制最多选 3 项。描述与 Database 字段定义中的"描述"完全一致（忽略大小写与首尾空格）。';
$string['multimenu_limit_hint'] = '该字段最多只能选择 {max} 项。';

// 链接卡片预览。
$string['linkcard_enable'] = '启用 Database 条目中的链接卡片预览';
$string['linkcard_enable_desc'] = '启用后，在 Database 数据库条目的阅读视图中，单独占一行的独立链接会自动渲染为"左侧图片/图标 + 右侧标题/描述/来源"的预览卡片。卡片整体可点击并在新标签页打开原链接。正文中内嵌的链接不受影响。';