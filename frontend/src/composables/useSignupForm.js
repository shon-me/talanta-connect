import { computed, onUnmounted, reactive, ref, watch } from "vue";
import { registerUser, resendVerificationEmail } from "@/services/authService";
import { rules } from "@/utils/validators";

const RESEND_COOLDOWN_SECONDS = 5 * 60;

export function useSignupForm({ onSuccess } = {}) {
  const form = reactive({
    name: "",
    email: "",
    password: "",
    password_confirmation: "",
    role_id: 1,
  });
  const formRef = ref(null);
  const loading = ref(false);
  const error = ref("");
  const success = ref("");
  const showPassword = ref(false);
  const submittedEmail = ref("");
  const resendCooldown = ref(0);
  const resendLoading = ref(false);
  const resendError = ref("");
  const resendSuccess = ref("");
  let cooldownTimer;

  const resendCountdown = computed(() => {
    const minutes = Math.floor(resendCooldown.value / 60);
    const seconds = String(resendCooldown.value % 60).padStart(2, "0");
    return `${minutes}:${seconds}`;
  });

  function startResendCooldown() {
    clearInterval(cooldownTimer);
    resendCooldown.value = RESEND_COOLDOWN_SECONDS;
    cooldownTimer = setInterval(() => {
      if (resendCooldown.value <= 1) {
        resendCooldown.value = 0;
        clearInterval(cooldownTimer);
        cooldownTimer = undefined;
        return;
      }

      resendCooldown.value -= 1;
    }, 1000);
  }

  onUnmounted(() => clearInterval(cooldownTimer));

  watch(
    () => form.password,
    () => {
      if (form.password) formRef.value?.validate();
      if (form.password_confirmation) formRef.value?.validate();
    },
  );

  const fieldRules = {
    name: [rules.required("Full name")],
    email: [rules.required("Email"), rules.email],
    password: [rules.required("Password"), rules.minLength(8)],
    password_confirmation: [
      rules.required("Confirm Password"),
      rules.confirmPassword(() => form.password),
    ],
  };

  async function submit() {
    error.value = "";
    success.value = "";
    const { valid } = await formRef.value.validate();
    if (!valid) return;

    loading.value = true;
    try {
      const user = await registerUser({ ...form });
      submittedEmail.value = user?.email || form.email;
      onSuccess?.(user);
      success.value = "A verification link has been sent to your email. Verify your address before logging in.";
      startResendCooldown();
    } catch (err) {
      // BACKEND: err.fields holds per-field errors from a 400 response (e.g. duplicate email).
      // Map them onto the inputs here if you want field-level messages instead of one banner.
      error.value = err.message || "Something went wrong. Try again.";
    } finally {
      loading.value = false;
    }
  }

  async function resend() {
    if (!submittedEmail.value || resendCooldown.value > 0 || resendLoading.value) return;

    resendError.value = "";
    resendSuccess.value = "";
    resendLoading.value = true;
    try {
      const response = await resendVerificationEmail(submittedEmail.value);
      resendSuccess.value = response?.message || "A new verification email has been sent.";
      startResendCooldown();
    } catch (err) {
      resendError.value = err.message || "Could not resend the verification email. Try again.";
    } finally {
      resendLoading.value = false;
    }
  }

  return {
    form,
    formRef,
    loading,
    error,
    success,
    showPassword,
    submittedEmail,
    resendCooldown,
    resendCountdown,
    resendLoading,
    resendError,
    resendSuccess,
    fieldRules,
    submit,
    resend,
  };
}
