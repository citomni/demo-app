<?php
declare(strict_types=1);
/*
 * This file is part of the CitOmni framework.
 * Low overhead, high performance, ready for anything.
 *
 * For more information, visit https://github.com/citomni
 *
 * Copyright (c) 2012-present Lars Grove Mortensen
 * SPDX-License-Identifier: MIT
 *
 * For full copyright, trademark, and license information,
 * please see the LICENSE file distributed with this source code.
 */

namespace App\Tests;

/*
 * Class loading of the suites and of the apps that they serve, not a suite of its own. A suite on
 * the real App requires this file and then tests/Support/cases.php. tests/bootstrap.php does so for
 * the suites with a double of App.
 *
 * Notes:
 * - The packages load from vendor/, which "composer install" fills. A suite that uses a class of a
 *   package that is not there fails.
 * - Composer's autoloader is never loaded, because it could load the kernel's App before a double
 *   is in place.
 */

\spl_autoload_register(static function (string $class): void {
	// Longest prefix first: App\Tests\ is also under App\.
	static $roots = [
		'App\\Tests\\'              => __DIR__ . '/',
		'App\\'                     => __DIR__ . '/../src/',
		'CitOmni\\DemoProvider\\'   => __DIR__ . '/../vendor/citomni/demo-provider/src/',
		'CitOmni\\Http\\'           => __DIR__ . '/../vendor/citomni/http/src/',
		'CitOmni\\Infrastructure\\' => __DIR__ . '/../vendor/citomni/infrastructure/src/',
		'CitOmni\\Kernel\\'         => __DIR__ . '/../vendor/citomni/kernel/src/',
		'CitOmni\\Testing\\'        => __DIR__ . '/../vendor/citomni/testing/src/',
	];

	foreach ($roots as $prefix => $dir) {
		if (\str_starts_with($class, $prefix)) {
			$file = $dir . \str_replace('\\', '/', \substr($class, \strlen($prefix))) . '.php';
			if (\is_file($file)) {
				require $file;
			} elseif (!\is_dir($dir)) {
				// src/ and tests/ are always there, so vendor/ lacks the package. That is a
				// fault of the installation, and the suite fails.
				throw new \RuntimeException($class . ' belongs to a package that is not in vendor/. Run "composer install" in the app root first.');
			}
			return;
		}
	}
});
