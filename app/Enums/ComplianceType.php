<?php

namespace App\Enums;

enum ComplianceType: string
{
    case Books = 'books';
    case Accounts = 'accounts';
    case ProvisionalTax = 'qpd';
    case IncomeTax = 'itf12c';
    case Clearance = 'itf263';
    case RegistryReturn = 'registry_return';
    case Vat = 'vat';
    case EmployerReturns = 'employer_returns';

    public function label(): string
    {
        return match ($this) {
            self::Books => 'Monthly bookkeeping',
            self::Accounts => 'Year-end financial statements',
            self::ProvisionalTax => 'Quarterly provisional tax (QPD)',
            self::IncomeTax => 'Annual corporate income tax (ITF12C)',
            self::Clearance => 'Tax clearance check (ITF263)',
            self::RegistryReturn => 'Companies Registry annual return',
            self::Vat => 'VAT return',
            self::EmployerReturns => 'Employer returns',
        };
    }
}
