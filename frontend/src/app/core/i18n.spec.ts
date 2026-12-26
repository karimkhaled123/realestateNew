import { TestBed } from '@angular/core/testing';
import { I18n } from './i18n';

describe('I18n', () => {
  it('shows prices the way each currency is written', () => {
    const i18n = TestBed.inject(I18n);
    expect(i18n.price(4.5, 'USD')).toBe('$4.50');
    expect(i18n.price(120000, 'LBP')).toBe('120,000 LBP');
    i18n.lang.set('ar');
    expect(i18n.price(120000, 'LBP')).toBe('120,000 ل.ل.');
  });

  it('shows short distances in metres', () => {
    const i18n = TestBed.inject(I18n);
    expect(i18n.distance(0.234)).toBe('230 m');
    expect(i18n.distance(1.26)).toBe('1.3 km');
  });

  it('names days with 0 as Sunday', () => {
    expect(TestBed.inject(I18n).weekday(0)).toBe('Sunday');
  });

  it('changes the direction of the page for Arabic', () => {
    TestBed.inject(I18n).lang.set('ar');
    TestBed.tick();
    expect(document.documentElement.dir).toBe('rtl');
  });
});
