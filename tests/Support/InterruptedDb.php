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

namespace App\Tests\Support;

use CitOmni\Infrastructure\Service\Db;

/**
 * InterruptedDb: Real db service that runs an action of the case right before its next write.
 *
 * Puts a competing write between what the code under test has read and what it writes, so a race
 * has the same outcome in every run. What the competitor does is for the case to say.
 *
 * Rules:
 * - Change no statement, parameter or result of the real service.
 *
 * Typical usage:
 *   $app = $testApp->app(services: ['db' => InterruptedDb::class]);
 *   $app->db->beforeWrite = fn() => $database->connection->query('UPDATE ...');
 */
class InterruptedDb extends Db {

	/** Action that runs once, right before the next write, an insert included; null when none is left. */
	public ?\Closure $beforeWrite = null;


	/**
	 * Run the action of the case when one is left, and then the statement.
	 *
	 * @param  string  $sql
	 * @param  list<scalar|null>  $params
	 * @return int
	 * @see \CitOmni\Infrastructure\Service\Db::execute()  The parameters, the result and what is thrown.
	 */
	public function execute(string $sql, array $params = []): int {
		// Taken first, so that a write that the action makes through this service does not run it again.
		$action = $this->beforeWrite;
		$this->beforeWrite = null;

		if ($action !== null) {
			$action();
		}

		return parent::execute($sql, $params);
	}

}
