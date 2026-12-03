package com.nongsan.repository;

import com.nongsan.entity.Contact;
import org.springframework.data.jpa.repository.JpaRepository;
import org.springframework.stereotype.Repository;

import java.util.List;

@Repository
public interface ContactRepository extends JpaRepository<Contact, Integer> {
    List<Contact> findAllByOrderByNgayGuiDesc();

    long countByTrangThai(Integer trangThai);
}
