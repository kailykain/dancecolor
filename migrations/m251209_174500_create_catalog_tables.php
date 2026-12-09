<?php

declare(strict_types=1);

use yii\db\Migration;

/**
 * Creates tables of the product catalog, promotions, promo codes and gift rules.
 */
class m251209_174500_create_catalog_tables extends Migration
{
    private const TABLE_OPTIONS = 'CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE=InnoDB';

    /**
     * {@inheritdoc}
     */
    public function safeUp(): void
    {
        $this->createLegalEntityTable();
        $this->createCategoryTable();
        $this->createProductTable();
        $this->createProductCategoryTable();
        $this->createPromotionTable();
        $this->createCategoryPromotionTable();
        $this->createPromoCodeTable();
        $this->createGiftRuleTable();
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown(): void
    {
        $this->dropForeignKey('fk-gift_rule-product', 'gift_rule');
        $this->dropTable('gift_rule');

        $this->dropTable('promo_code');

        $this->dropForeignKey('fk-category_promotion-promotion', 'category_promotion');
        $this->dropForeignKey('fk-category_promotion-category', 'category_promotion');
        $this->dropTable('category_promotion');

        $this->dropTable('promotion');

        $this->dropForeignKey('fk-product_category-category', 'product_category');
        $this->dropForeignKey('fk-product_category-product', 'product_category');
        $this->dropTable('product_category');

        $this->dropForeignKey('fk-product-legal_entity', 'product');
        $this->dropTable('product');

        $this->dropForeignKey('fk-category-parent', 'category');
        $this->dropTable('category');

        $this->dropTable('legal_entity');
    }

    private function createLegalEntityTable(): void
    {
        $this->createTable('legal_entity', [
            'id' => $this->primaryKey()->unsigned(),
            'name' => $this->string(255)->notNull(),
            'created_at' => $this->dateTime()->null(),
            'updated_at' => $this->dateTime()->null(),
        ], self::TABLE_OPTIONS);

        $this->createIndex('uq-legal_entity-name', 'legal_entity', 'name', true);
    }

    private function createCategoryTable(): void
    {
        $this->createTable('category', [
            'id' => $this->primaryKey()->unsigned(),
            'name' => $this->string(255)->notNull(),
            'parent_id' => $this->integer()->unsigned()->null(),
            'is_active' => $this->boolean()->notNull()->defaultValue(true),
            'priority' => $this->integer()->notNull()->defaultValue(0),
            'created_at' => $this->dateTime()->null(),
            'updated_at' => $this->dateTime()->null(),
        ], self::TABLE_OPTIONS);

        $this->createIndex('idx-category-parent_id', 'category', 'parent_id');
        $this->createIndex('uq-category-parent-name', 'category', ['parent_id', 'name'], true);
        $this->addForeignKey(
            'fk-category-parent',
            'category',
            'parent_id',
            'category',
            'id',
            'SET NULL',
            'CASCADE',
        );
    }

    private function createProductTable(): void
    {
        $this->createTable('product', [
            'id' => $this->primaryKey()->unsigned(),
            'name' => $this->string(255)->notNull(),
            'price' => $this->integer()->notNull(),
            'legal_entity_id' => $this->integer()->unsigned()->notNull(),
            'is_active' => $this->boolean()->notNull()->defaultValue(true),
            'created_at' => $this->dateTime()->null(),
            'updated_at' => $this->dateTime()->null(),
        ], self::TABLE_OPTIONS);

        $this->createIndex('idx-product-legal_entity_id', 'product', 'legal_entity_id');
        $this->addForeignKey(
            'fk-product-legal_entity',
            'product',
            'legal_entity_id',
            'legal_entity',
            'id',
            'RESTRICT',
            'CASCADE',
        );
    }

    private function createProductCategoryTable(): void
    {
        $this->createTable('product_category', [
            'product_id' => $this->integer()->unsigned()->notNull(),
            'category_id' => $this->integer()->unsigned()->notNull(),
        ], self::TABLE_OPTIONS);

        $this->addPrimaryKey('pk-product_category', 'product_category', ['product_id', 'category_id']);
        $this->createIndex('idx-product_category-category_id', 'product_category', 'category_id');
        $this->addForeignKey(
            'fk-product_category-product',
            'product_category',
            'product_id',
            'product',
            'id',
            'CASCADE',
            'CASCADE',
        );
        $this->addForeignKey(
            'fk-product_category-category',
            'product_category',
            'category_id',
            'category',
            'id',
            'CASCADE',
            'CASCADE',
        );
    }

    private function createPromotionTable(): void
    {
        $this->createTable('promotion', [
            'id' => $this->primaryKey()->unsigned(),
            'name' => $this->string(255)->notNull(),
            'discount_percent' => $this->integer()->notNull(),
            'date_from' => $this->date()->notNull(),
            'date_to' => $this->date()->notNull(),
            'is_active' => $this->boolean()->notNull()->defaultValue(true),
            'priority' => $this->integer()->notNull()->defaultValue(0),
            'created_at' => $this->dateTime()->null(),
            'updated_at' => $this->dateTime()->null(),
        ], self::TABLE_OPTIONS);
    }

    private function createCategoryPromotionTable(): void
    {
        $this->createTable('category_promotion', [
            'category_id' => $this->integer()->unsigned()->notNull(),
            'promotion_id' => $this->integer()->unsigned()->notNull(),
        ], self::TABLE_OPTIONS);

        $this->addPrimaryKey('pk-category_promotion', 'category_promotion', ['category_id', 'promotion_id']);
        $this->createIndex('idx-category_promotion-promotion_id', 'category_promotion', 'promotion_id');
        $this->addForeignKey(
            'fk-category_promotion-category',
            'category_promotion',
            'category_id',
            'category',
            'id',
            'CASCADE',
            'CASCADE',
        );
        $this->addForeignKey(
            'fk-category_promotion-promotion',
            'category_promotion',
            'promotion_id',
            'promotion',
            'id',
            'CASCADE',
            'CASCADE',
        );
    }

    private function createPromoCodeTable(): void
    {
        $this->createTable('promo_code', [
            'id' => $this->primaryKey()->unsigned(),
            'name' => $this->string(255)->notNull(),
            'code' => $this->string(64)->notNull(),
            'discount_percent' => $this->integer()->notNull(),
            'date_from' => $this->date()->notNull(),
            'date_to' => $this->date()->notNull(),
            'min_order_amount' => $this->integer()->notNull()->defaultValue(0),
            'is_active' => $this->boolean()->notNull()->defaultValue(true),
            'created_at' => $this->dateTime()->null(),
            'updated_at' => $this->dateTime()->null(),
        ], self::TABLE_OPTIONS);

        $this->createIndex('uq-promo_code-code', 'promo_code', 'code', true);
    }

    private function createGiftRuleTable(): void
    {
        $this->createTable('gift_rule', [
            'id' => $this->primaryKey()->unsigned(),
            'product_id' => $this->integer()->unsigned()->null(),
            'min_order_amount' => $this->integer()->notNull()->defaultValue(0),
            'is_active' => $this->boolean()->notNull()->defaultValue(true),
            'created_at' => $this->dateTime()->null(),
            'updated_at' => $this->dateTime()->null(),
        ], self::TABLE_OPTIONS);

        $this->createIndex('idx-gift_rule-product_id', 'gift_rule', 'product_id');
        $this->addForeignKey(
            'fk-gift_rule-product',
            'gift_rule',
            'product_id',
            'product',
            'id',
            'SET NULL',
            'CASCADE',
        );
    }
}
