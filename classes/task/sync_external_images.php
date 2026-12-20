<?php
// This file is part of Moodle - http://moodle.org/

namespace local_mention\task;

use local_mention\observer\database_observer;

defined('MOODLE_INTERNAL') || die();

/**
 * 存量 Database 条目外部图片本地化补扫任务（adhoc task，分批执行）。
 *
 * 由管理页 /local/mention/sync_external_images.php 按批入队。
 * 每个任务处理一批条目（custom_data.recordids），逐条调用
 * database_observer::localize_external_images()，下载正文中的外部图片
 * 并替换为 @@PLUGINFILE@@ 本地引用，补扫修复功能上线前已保存的存量内容。
 *
 * 与保存条目时的本地化共用同一实现，幂等：已替换为 @@PLUGINFILE@@ 的
 * 本地图片、本站域名图片、CDN 白名单域名图片会被跳过，重复入队安全。
 */
class sync_external_images extends \core\task\adhoc_task {

    /**
     * 执行一批条目的图片本地化。
     */
    public function execute(): void {
        global $DB;

        $data = $this->get_custom_data();
        if (empty($data->recordids) || !is_array($data->recordids)) {
            return;
        }

        $failed = 0;
        foreach ($data->recordids as $recordid) {
            $recordid = (int)$recordid;
            $record = $DB->get_record('data_records', ['id' => $recordid]);
            if (!$record || empty($record->dataid)) {
                continue;
            }

            // 通过 data 表拿到所属课程，再精确定位该课程内的模块实例。
            // 一个 data 活动可能被复制/部署到多个课程，不传 course 时
            // get_coursemodule_from_instance 可能命中多条记录报错。
            $datarecord = $DB->get_record('data', ['id' => (int)$record->dataid]);
            if (!$datarecord || empty($datarecord->course)) {
                continue;
            }

            $cm = get_coursemodule_from_instance('data', (int)$record->dataid, (int)$datarecord->course);
            if (!$cm) {
                continue;
            }

            try {
                database_observer::localize_external_images($cm, $record);
            } catch (\Exception $e) {
                $failed++;
                debugging("local_mention: 补扫条目 $recordid 失败: " . $e->getMessage(), DEBUG_DEVELOPER);
            }
        }

        if (isset($data->taskindex)) {
            mtrace("local_mention 补扫任务 {$data->taskindex} 完成，处理记录数：" . count($data->recordids) . "，失败：$failed");
        }
    }
}