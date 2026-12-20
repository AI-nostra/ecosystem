<?php

declare(strict_types=1);

namespace AiNostra\PersonDocuments;

use AiNostra\Documents\Types\DocumentCategory as Category;
use AiNostra\Documents\Types\DocumentType;
use AiNostra\Documents\Types\DocumentTypeRegistry;
use AiNostra\Documents\Types\Sensitivity;
use AiNostra\PersonDocuments\Schemas\DeathCertificateAttributes;
use AiNostra\PersonDocuments\Schemas\NameChangeCertificateAttributes;

/**
 * The universal person document catalog. Country-specific variants (with their own
 * validity and schemas) are registered by country catalogs, e.g. "ge.passport".
 */
final class PersonDocumentTypes
{
    /** EU driving licence categories (Directive 2006/126/EC). */
    public const array DRIVING_CATEGORIES = ['AM', 'A1', 'A2', 'A', 'B1', 'B', 'BE', 'C1', 'C1E', 'C', 'CE', 'D1', 'D1E', 'D', 'DE', 'T'];

    public static function register(DocumentTypeRegistry $types): void
    {
        foreach (self::all() as $type) {
            if (! $types->has($type->code)) {
                $types->register($type);
            }
        }
    }

    /**
     * @return list<DocumentType>
     */
    public static function all(): array
    {
        return [
            DocumentType::make('id_card', 'Identity card', Category::Identity)->oneInForcePerHolder(),
            DocumentType::make('passport', 'Passport', Category::Travel),
            DocumentType::make('residence_permit', 'Residence permit', Category::Immigration)->oneInForcePerHolder(),
            DocumentType::make('visa', 'Visa', Category::Immigration),
            DocumentType::make('work_permit', 'Work permit', Category::Immigration),
            DocumentType::make('birth_certificate', 'Birth certificate', Category::CivilStatus),
            DocumentType::make('marriage_certificate', 'Marriage certificate', Category::CivilStatus),
            DocumentType::make('divorce_certificate', 'Divorce certificate', Category::CivilStatus),
            DocumentType::make('death_certificate', 'Death certificate', Category::CivilStatus)->schema(DeathCertificateAttributes::class),
            DocumentType::make('name_change_certificate', 'Name change certificate', Category::CivilStatus)->schema(NameChangeCertificateAttributes::class),
            DocumentType::make('diploma', 'Diploma', Category::Education),
            DocumentType::make('professional_licence', 'Professional licence', Category::Professional),
            DocumentType::make('driving_licence', 'Driving licence', Category::Driving)->entitlements(self::DRIVING_CATEGORIES)->oneInForcePerHolder(),
            DocumentType::make('health_insurance_certificate', 'Health insurance certificate', Category::Insurance),
            DocumentType::make('insurance_certificate', 'Insurance certificate', Category::Insurance),
            DocumentType::make('tax_registration_certificate', 'Tax registration certificate', Category::TaxSocial),
            DocumentType::make('military_service_record', 'Military service record', Category::Military)->sensitivity(Sensitivity::Sensitive),
            DocumentType::make('criminal_record_certificate', 'Criminal record certificate', Category::Legal)->sensitivity(Sensitivity::Sensitive),
            DocumentType::make('medical_certificate', 'Medical certificate', Category::Medical)->sensitivity(Sensitivity::Special),
        ];
    }
}
