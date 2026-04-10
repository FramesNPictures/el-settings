<?php

namespace Fnp\Settings\Attributes;

use Attribute;
use Fnp\Settings\Enums\ESettingType;

#[Attribute(Attribute::TARGET_CLASS | Attribute::IS_REPEATABLE)]
class UseSetting
{
    public function __construct(
        public string $config,
        public ESettingType $type = ESettingType::String,
        public ?string $description = null
    ) {}
}
