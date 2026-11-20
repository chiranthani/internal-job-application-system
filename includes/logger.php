
<?php

function logError($message, $type = 'ERROR')
{
    $logDirectory = __DIR__ . '/../logs';
    $logFile = $logDirectory . '/error.log';

    
    if (!is_dir($logDirectory)) {
        mkdir($logDirectory, 0755, true);
    }

   
    $logMessage = sprintf("[%s] [%s] %s\n",date('Y-m-d H:i:s'),$type,$message);

    // type 3 - Append the message to a file.
    error_log($logMessage, 3, $logFile);
}
