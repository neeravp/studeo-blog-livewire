<?php

declare(strict_types=1);

use Studeo\Blog\Support\InputData;
use Studeo\Blog\Support\OutputData;
use Studeo\Check\Engine\RuleSet;
use Studeo\Check\Profiles\Cap1Rules;
use Studeo\Check\Rules\Laravel\NoDtoInLivewireState;

if (! class_exists(BlogLivewireCheckRules::class, false)) {
    final class BlogLivewireCheckRules
    {
        public function rules(): RuleSet
        {
            return Cap1Rules::make()->rules()->merge(
                RuleSet::of(
                    NoDtoInLivewireState::options(
                        inputBase: InputData::class,
                        outputBase: OutputData::class,
                    ),
                ),
            );
        }
    }
}

return BlogLivewireCheckRules::class;
