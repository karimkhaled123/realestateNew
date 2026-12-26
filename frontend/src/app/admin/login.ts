import { HttpErrorResponse } from '@angular/common/http';
import { Component, inject, signal } from '@angular/core';
import { FormControl, FormGroup, ReactiveFormsModule, Validators } from '@angular/forms';
import { Router } from '@angular/router';
import { Auth } from '../core/auth';
import { errorText } from './models';

@Component({
  selector: 'app-login',
  imports: [ReactiveFormsModule],
  template: `
    <main class="page narrow">
      <h1>Admin sign in</h1>
      <form class="stack" [formGroup]="form" (ngSubmit)="submit()">
        <label
          ><span>Email</span><input type="email" formControlName="email" autocomplete="username"
        /></label>
        <label
          ><span>Password</span
          ><input type="password" formControlName="password" autocomplete="current-password"
        /></label>
        @if (error()) {
          <p class="error" role="alert">{{ error() }}</p>
        }
        <button class="button" type="submit" [disabled]="busy()">Sign in</button>
      </form>
    </main>
  `,
})
export class Login {
  private readonly auth = inject(Auth);
  private readonly router = inject(Router);
  protected readonly busy = signal(false);
  protected readonly error = signal('');
  protected readonly form = new FormGroup({
    email: new FormControl('', {
      nonNullable: true,
      validators: [Validators.required, Validators.email],
    }),
    password: new FormControl('', { nonNullable: true, validators: Validators.required }),
  });

  protected async submit(): Promise<void> {
    if (this.form.invalid) {
      this.error.set('Enter your email and password.');
      return;
    }
    this.busy.set(true);
    this.error.set('');
    const { email, password } = this.form.getRawValue();
    try {
      await this.auth.login(email, password);
      await this.router.navigateByUrl('/admin/shops');
    } catch (error) {
      const wrong = error instanceof HttpErrorResponse && error.status === 401;
      this.error.set(wrong ? 'Wrong email or password.' : errorText(error));
    } finally {
      this.busy.set(false);
    }
  }
}
