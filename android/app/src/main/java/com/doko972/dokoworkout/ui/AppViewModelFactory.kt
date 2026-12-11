package com.doko972.dokoworkout.ui

import androidx.lifecycle.ViewModelProvider.AndroidViewModelFactory.Companion.APPLICATION_KEY
import androidx.lifecycle.viewmodel.CreationExtras
import com.doko972.dokoworkout.DokoApp
import com.doko972.dokoworkout.data.Repository

// Dans une fabrique de ViewModel : donne accès au Repository créé par AppContainer
fun CreationExtras.repository(): Repository = (this[APPLICATION_KEY] as DokoApp).container.repository
