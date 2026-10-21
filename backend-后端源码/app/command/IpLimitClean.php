<?php

namespace app\command;

use think\console\Command;
use think\console\Input;
use think\console\Output;
use think\facade\Db;

class IpLimitClean extends Command
{
    protected function configure()
    {
        $this->setName("iplimit:clean")
            ->setDescription("Clean IP limit records older than 48 hours");
    }

    protected function execute(Input $input, Output $output)
    {
        $threshold = date('Y-m-d H:i:s', strtotime('-48 hours'));
        $deleted = Db::name('order_ip_limit')
            ->where('createtime', '<', $threshold)
            ->delete();

        $output->writeln("Cleaned {$deleted} expired IP limit records.");
    }
}
