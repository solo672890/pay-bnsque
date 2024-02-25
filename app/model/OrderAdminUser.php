<?php

namespace app\model;

use support\Model;
use app\traits\TableTrait;

class OrderAdminUser extends Model
{
    use TableTrait;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'order_admin_user';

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
    public $timestamps = true;

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->init();
    }

}