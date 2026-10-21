<?php
namespace app\command;

use think\console\Command;
use think\console\Input;
use think\console\input\Argument;
use think\console\input\Option;
use think\console\Output;

class LogClean extends Command
{
    // 保留日志的天数
    protected $daysToKeep = 30;

    protected function configure()
    {
        $this->setName('log:clean')
            ->setDescription('Clean up old API log files')
            ->addOption('days', 'd', Option::VALUE_OPTIONAL, 'Number of days to keep logs', 30)
            ->addOption('dry-run', null, Option::VALUE_NONE, 'Dry run - show what would be deleted without actually deleting');
    }

    protected function execute(Input $input, Output $output)
    {
        // 获取选项参数
        $days = $input->getOption('days');
        $dryRun = $input->getOption('dry-run');

        if ($days) {
            $this->daysToKeep = (int)$days;
        }

        $output->writeln("Starting log cleanup. Keeping logs from the last {$this->daysToKeep} days.");

        if ($dryRun) {
            $output->writeln("Dry run mode - no files will be actually deleted.");
        }

        // 清理日志
        $deletedCount = $this->cleanLogs($dryRun, $output);

        $output->writeln("Log cleanup completed. {$deletedCount} files deleted.");
    }

    /**
     * 清理过期日志文件
     */
    protected function cleanLogs($dryRun = false, $output = null)
    {
        $logBasePath = app()->getRuntimePath() . 'ApiLog/';
        $deletedCount = 0;

        // 计算30天前的时间戳
        $cutoffTime = time() - ($this->daysToKeep * 24 * 3600);

        // 遍历所有年月目录
        $yearMonths = glob($logBasePath . '*', GLOB_ONLYDIR);

        foreach ($yearMonths as $yearMonth) {
            // 遍历目录中的所有日志文件
            $logFiles = glob($yearMonth . '/*.{log,log.gz}', GLOB_BRACE);

            foreach ($logFiles as $logFile) {
                // 获取文件修改时间
                $fileTime = filemtime($logFile);

                // 检查文件是否过期
                if ($fileTime < $cutoffTime) {
                    if ($output) {
                        $output->writeln("Deleting: " . basename($logFile) . " (modified: " . date('Y-m-d', $fileTime) . ")");
                    }

                    // 如果不是干跑模式，实际删除文件
                    if (!$dryRun) {
                        if (unlink($logFile)) {
                            $deletedCount++;
                        } else {
                            if ($output) {
                                $output->writeln("Failed to delete: " . basename($logFile));
                            }
                        }
                    } else {
                        $deletedCount++; // 在干跑模式下也计数
                    }
                }
            }

            // 检查目录是否为空，如果为空则删除目录
            if (!$dryRun && count(glob($yearMonth . '/*')) === 0) {
                rmdir($yearMonth);
                if ($output) {
                    $output->writeln("Removed empty directory: " . basename($yearMonth));
                }
            }
        }

        return $deletedCount;
    }
}