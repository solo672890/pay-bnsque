<?php

namespace app\model;

use support\Model;
use app\traits\TableTrait;

class OrderUserMerchant extends Model
{
    use TableTrait;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'order_user_merchant';

    /**
     * The primary key associated with the table.
     *
     * @var string
     */
    protected $primaryKey = 'id';

    /**
     * Indicates if the model should be timestamped.
     *
     * @var bool
     */
    public $timestamps = true; //false

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->init();
    }

}