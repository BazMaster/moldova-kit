<?php

declare(strict_types=1);

namespace BazMaster\MoldovaKit\Phone;

enum PhoneType: string
{
    case Mobile = 'mobile';
    case Landline = 'landline';
    /** Fixed or nomadic service that is not tied to a town, for example internet telephony. */
    case LocationIndependent = 'location_independent';
    /** Machine to machine and Internet of Things. */
    case Machine = 'machine';
    case Freephone = 'freephone';
    case UniversalAccess = 'universal_access';
    case SharedCost = 'shared_cost';
    case Transport = 'transport';
    case DataAccess = 'data_access';
    case Premium = 'premium';
}
