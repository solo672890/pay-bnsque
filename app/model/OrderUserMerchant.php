<?php

namespace app\model;

use support\Model;

class OrderUserMerchant extends Model
{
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
    public $timestamps = false;
}