<?php
return ['endpoint'=>env('REPORT_BLOB_ENDPOINT','http://127.0.0.1:10000/c360reports'),'public_endpoint'=>env('REPORT_BLOB_PUBLIC_ENDPOINT','http://127.0.0.1:10000/c360reports'),'account'=>env('REPORT_BLOB_ACCOUNT','c360reports'),'key'=>env('REPORT_BLOB_KEY'),'container'=>'reports'];
