<template>
  <Heading>Login</Heading>
  <form @submit.prevent="submit">
    <TextInput
      id="name"
      label="Nome"
      v-model="form.name"
      :error="errors.name?.[0]" />
    <TextInput
      id="password"
      label="Password"
      type="password"
      v-model="form.password"
      :error="errors.password?.[0]" />
    <PrimaryButton :disabled="loading" type="submit">
      <span v-if="!loading">Login</span>
      <span v-else>Loggando...</span>
    </PrimaryButton>
    <Link href="/register" class="text-sky-200 text-sm font-bold ml-2">Registrati</Link>
    <div v-if="errors.general" class="text-red-600">{{ errors.general }}</div>
  </form>
</template>

<script setup>
  import { ref} from 'vue'
  import { Link} from '@inertiajs/vue3'
  import TextInput from '@/Components/TextInput.vue'
  import PrimaryButton from '@/Components/PrimaryButton.vue'
  import Heading from '../../Components/Heading.vue'

  const form = ref({ name: '', password: '' })
  const errors = ref({})
  const loading = ref(false)

  const submit = async () => {
    errors.value = {}
    loading.value = true
    try {
      const res = await fetch('/login-ajax', {
      method: 'POST',
      headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
      },
      body: JSON.stringify(form.value)
      })

      if (res.ok) {

      location.href = '/'
      } else if (res.status === 422) {
      const data = await res.json()
      errors.value = data.errors || {}
      } else {
      errors.value.general = 'Errore sconosciuto'
      }
    } catch (e) {
        errors.value.general = 'Errore di rete'
    }
    loading.value = false
  }
</script>