<?php

declare(strict_types=1);

use Studeo\BlogLivewire\Tests\ProductionTestCase;
use Studeo\BlogLivewire\Tests\TestCase;

uses(TestCase::class)->in('Feature');
uses(ProductionTestCase::class)->in('Production');
