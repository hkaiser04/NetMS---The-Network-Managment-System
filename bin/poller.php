<?php // Cron: * * * * * php /pfad/netmon/poller.php
require __DIR__.'/../lib/core.php';
if(PHP_SAPI!=='cli') exit('CLI only');
poll_stale(55); flush_alerts();
