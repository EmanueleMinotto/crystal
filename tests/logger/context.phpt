--TEST--
Logger shared context, every level and the default implementation
--FILE--
<?php

$mf = require_once(__DIR__.'/../../crystal.php');

$mf(function () use ($mf) {
    $logger = $mf('logger');

    $logger->setImplementation(function ($level, $message, $context) {
        echo $level, ': ', $message, ' ', json_encode($context), "\n";
    });

    $logger->setContext(array('a' => 1, 'b' => 2));
    $logger->addContext('c', 3);
    echo json_encode($logger->getContext()), "\n";

    $logger->unsetContext('a', 'c');
    echo json_encode($logger->getContext()), "\n";

    // the context of the call wins over the shared one
    $logger->notice('notice {b}', array('b' => 'call'));

    $logger->resetContext();
    echo json_encode($logger->getContext()), "\n";

    foreach (array('emergency', 'alert', 'critical', 'error', 'warning', 'notice', 'info', 'debug') as $level) {
        $logger->$level($level);
    }

    // back to syslog, it doesn't output anything
    $logger->resetImplementation();
    $logger->info('syslog');
    echo "done\n";
});

?>
--EXPECT--
{"a":1,"b":2,"c":3}
{"b":2}
notice: notice call {"b":"call"}
[]
emergency: emergency []
alert: alert []
critical: critical []
error: error []
warning: warning []
notice: notice []
info: info []
debug: debug []
done
