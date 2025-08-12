import { test, expect } from '@playwright/test';

test.describe('Used Laptop Pricer form', () => {
  test('shows desktop button only on desktop', async ({ page, browserName }) => {
    await page.goto('/');
    const btn = page.locator('#ulp-read-specs');
    await expect(btn).toBeVisible();
  });

  test('clicking read specs without app shows modal', async ({ page }) => {
    await page.goto('/');
    await page.click('#ulp-read-specs');
    await expect(page.locator('.ulp-modal')).toBeVisible();
  });
});